@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $fq = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0'; $total = collect($lines)->sum('amount'); $open = collect($lines)->filter(fn ($l) => empty($l->billed))->sum('amount'); @endphp
<style>
  .bl-calc > td { background:#fafbff !important; padding:0 !important; }
  .bl-box { padding:14px 18px 18px; }
  .bl-steps div { display:flex; gap:10px; align-items:baseline; font-size:.84rem; margin-bottom:7px; }
  .bl-steps span { flex:none; width:20px; height:20px; border-radius:50%; background:var(--accent); color:#fff; font-size:.7rem; font-weight:800; display:inline-flex; align-items:center; justify-content:center; }
  .bl-h { font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:14px 0 6px; }
  .bl-mini { background:#fff; border:1px solid var(--line); border-radius:8px; overflow:hidden; max-width:100%; }
  .bl-mini td, .bl-mini th { font-size:.78rem !important; }
  .bl-hit td { background:#eef0ff !important; font-weight:800; }
  .bl-days { display:flex; align-items:flex-end; gap:3px; height:90px; padding:6px 4px 0; background:#fff; border:1px solid var(--line); border-radius:8px; }
  .bl-days div { flex:1; height:100%; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; gap:2px; min-width:0; }
  .bl-days i { display:block; width:100%; max-width:16px; background:var(--accent); border-radius:3px 3px 0 0; min-height:1px; }
  .bl-days span { font-size:.56rem; color:var(--muted); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Storage &amp; handling billing</h1><p>Charges worked out from each customer's tariff, slabs and stock — turned into a job order to invoice</p></div>
        <div class="mz-right"><a href="{{ route('tariff.index') }}" class="mz-hb"><i class="mdi mdi-file-document"></i> Tariffs</a></div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
      @unless($ready)<div class="mz-alert err">Run <b>wms_tariff_billing.sql</b> first.</div>@endunless

      <form class="mz-card wbar" method="GET" style="margin-bottom:14px;border-radius:12px">
        <select name="customer_id" class="fc" style="max-width:260px" required>
          <option value="">Select customer</option>
          @foreach($customers as $c)<option value="{{ $c->id }}" {{ $customerId === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
        </select>
        <input type="month" name="month" value="{{ $month }}" class="fc" onchange="this.form.from.value='';this.form.to.value='';">
        <span class="wl-sub">or</span>
        <input type="date" name="from" value="{{ $from }}" class="fc"><input type="date" name="to" value="{{ $to }}" class="fc">
        <button class="mz-btn primary" type="submit"><i class="mdi mdi-calculator"></i> Calculate</button>
      </form>

      @if($customerId)
        @foreach($warn as $w)<div class="mz-alert err">{{ $w }}</div>@endforeach

        <div class="mz-card" style="overflow:hidden;margin-bottom:14px">
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th>Charge</th><th>Type</th><th>Basis</th><th class="n">Quantity</th><th>Slab</th><th class="n">Rate</th><th class="n">Amount</th><th>How</th><th></th></tr></thead>
              <tbody>
                @forelse($lines as $l)
                  <tr>
                    <td><b>{{ $l->charge }}</b></td>
                    <td>{{ $kinds[$l->kind] ?? $l->kind }}</td>
                    <td>{{ $l->unit }}</td>
                    <td class="n">{{ $fq($l->qty) }}</td>
                    <td><span class="wpill info">{{ $l->slab }}</span></td>
                    <td class="n">{{ rtrim(rtrim(number_format($l->rate, 4), '0'), '.') }}</td>
                    <td class="n"><b>{{ number_format($l->amount, $dec) }}</b>@if($l->min)<div class="wl-sub">minimum charge</div>@endif
                      @if(!empty($l->billed))<div><a class="wpill ok" style="text-decoration:none" href="{{ route('job-order.view', $l->billed->job_order_id) }}">billed · {{ $l->billed->job_number }}</a></div>@endif</td>
                    <td class="wl-sub">{{ $l->detail }}</td>
                    <td><span class="wl-act"><button type="button" class="mz-btn" data-calc="{{ $loop->index }}">Calculation</button><a class="mz-btn" href="{{ route('wms.tariff.rules', $l->tariff->id) }}">Rules</a></span></td>
                  </tr>
                  <tr class="bl-calc" id="calc{{ $loop->index }}" style="display:none"><td colspan="9">
                    @php $u = $l->basis; @endphp
                    <div class="bl-box">
                      <div class="bl-steps">
                        @if($l->kind === 'storage')
                          <div><span>1</span>Each day, every lot's quantity on hand × its {{ $u }} per unit{{ $l->free_days ? ', skipping its first ' . $l->free_days . ' free days' : '' }}, added up over {{ $l->days }} days = <b>{{ $fq($l->total_md) }} {{ $u }}-days</b></div>
                          <div><span>2</span>Average {{ $u }} held = {{ $fq($l->total_md) }} ÷ {{ $l->days }} days = <b>{{ $fq($l->avg) }} {{ $u }}</b> → slab <b>{{ $l->slab }}</b> → rate <b>{{ $fq($l->rate) }}</b> per {{ $u }} per {{ $l->rate_per }}</div>
                          <div><span>3</span>@if($l->rate_per === 'day') {{ $fq($l->total_md) }} {{ $u }}-days × {{ $fq($l->rate) }} @else {{ $fq($l->avg) }} {{ $u }} × {{ $fq($l->rate) }} @endif = <b>{{ number_format($l->qty * $l->rate, $dec) }}</b>@if($l->min) → below the minimum charge, so <b>{{ number_format($l->amount, $dec) }}</b>@endif</div>
                        @elseif($l->kind === 'fixed')
                          <div><span>1</span>Fixed charge per bill = <b>{{ number_format($l->amount, $dec) }}</b></div>
                        @else
                          <div><span>1</span>{{ $l->kind === 'handling_in' ? 'Received' : 'Picked' }} in the period = <b>{{ $fq($l->qty) }} {{ $u }}</b> → slab <b>{{ $l->slab }}</b> → rate <b>{{ $fq($l->rate) }}</b></div>
                          <div><span>2</span>{{ $fq($l->qty) }} × {{ $fq($l->rate) }} = <b>{{ number_format($l->qty * $l->rate, $dec) }}</b>@if($l->min) → minimum charge <b>{{ number_format($l->amount, $dec) }}</b>@endif</div>
                        @endif
                      </div>

                      @if($l->slabs->count())
                        <div class="bl-h">Slabs</div>
                        <table class="mz-tbl bl-mini"><thead><tr><th class="n">From</th><th class="n">To</th><th class="n">Rate</th></tr></thead><tbody>
                          @foreach($l->slabs as $sl)
                            @php $hit = $l->slab === ($fq($sl->from_qty) . '–' . ($sl->to_qty === null ? '∞' : $fq($sl->to_qty))); @endphp
                            <tr class="{{ $hit ? 'bl-hit' : '' }}"><td class="n">{{ $fq($sl->from_qty) }}</td><td class="n">{{ $sl->to_qty === null ? 'and above' : $fq($sl->to_qty) }}</td><td class="n">{{ $fq($sl->rate) }}@if($hit) ◀@endif</td></tr>
                          @endforeach
                        </tbody></table>
                      @elseif($l->kind !== 'fixed')
                        <div class="wl-sub">No slabs — base rate {{ $fq($l->base_rate) }}.</div>
                      @endif

                      @if(count($l->lots))
                        <div class="bl-h">{{ $l->kind === 'storage' ? 'Lots' : ($l->kind === 'handling_in' ? 'Received lots' : 'Picks') }}</div>
                        <table class="mz-tbl bl-mini">
                          @if($l->kind === 'storage')
                            <thead><tr><th>Item</th><th>Received</th><th class="n">Qty received</th><th class="n">{{ $u }} / unit</th><th>Free until</th><th class="n">Days charged</th><th class="n">Avg qty held</th><th class="n">Picked in period</th><th class="n">{{ $u }}-days</th></tr></thead>
                            <tbody>@foreach($l->lots as $r)<tr><td>{{ $r->item }}</td><td>{{ sys_date($r->in) }}</td><td class="n">{{ $fq($r->qty) }}</td><td class="n">{{ $fq($r->unit) }}</td>
                              <td>{{ $r->free_to ? sys_date($r->free_to) : '—' }}</td><td class="n">{{ $r->days }}</td><td class="n">{{ $fq($r->avg_qty) }}</td><td class="n">{{ $r->out ? $fq($r->out) : '' }}</td><td class="n"><b>{{ $fq($r->md) }}</b></td></tr>@endforeach</tbody>
                            <tfoot><tr><th colspan="8">Total</th><th class="n">{{ $fq(collect($l->lots)->sum('md')) }}</th></tr></tfoot>
                          @else
                            <thead><tr><th>Item</th><th>{{ $l->kind === 'handling_in' ? 'Received' : 'Picked' }}</th><th class="n">Qty</th><th class="n">{{ $u }} / unit</th><th class="n">{{ $u }}</th></tr></thead>
                            <tbody>@foreach($l->lots as $r)<tr><td>{{ $r->item }}</td><td>{{ sys_date($r->in) }}</td><td class="n">{{ $fq($r->qty) }}</td><td class="n">{{ $fq($r->unit) }}</td><td class="n"><b>{{ $fq($r->md) }}</b></td></tr>@endforeach</tbody>
                            <tfoot><tr><th colspan="4">Total</th><th class="n">{{ $fq(collect($l->lots)->sum('md')) }}</th></tr></tfoot>
                          @endif
                        </table>
                      @endif

                      @if($l->kind === 'storage' && count($l->daily))
                        @php $mx = max(0.001, max($l->daily)); @endphp
                        <div class="bl-h">{{ $u }} held per day</div>
                        <div class="bl-days">
                          @foreach($l->daily as $d => $v)
                            <div title="{{ sys_date($d) }}: {{ $fq($v) }} {{ $u }}"><i style="height:{{ round($v / $mx * 100, 1) }}%"></i><span>{{ \Carbon\Carbon::parse($d)->format('d') }}</span></div>
                          @endforeach
                        </div>
                      @endif
                    </div>
                  </td></tr>
                @empty
                  <tr><td colspan="9" class="mz-empty">No tariff lines for this customer.</td></tr>
                @endforelse
              </tbody>
              @if(count($lines))<tfoot>
                <tr><th colspan="6">Total</th><th class="n">{{ number_format($total, $dec) }}</th><th colspan="2"></th></tr>
                @if($open + 0.005 < $total)<tr><th colspan="6">Not billed yet</th><th class="n">{{ number_format($open, $dec) }}</th><th colspan="2"></th></tr>@endif
              </tfoot>@endif
            </table>
          </div>
        </div>

        @if($open > 0 && $ready)
          <form method="POST" action="{{ route('wms.billing.generate') }}" style="display:flex;justify-content:flex-end" onsubmit="this.querySelector('button').disabled=true">
            @csrf
            <input type="hidden" name="customer_id" value="{{ $customerId }}"><input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="to" value="{{ $to }}">
            <button class="mz-btn primary" type="submit"><i class="mdi mdi-file-document"></i> Create job order for unbilled charges ({{ number_format($open, $dec) }})</button>
          </form>
        @endif

        @if($tariffs->count())
          <div class="mz-note" style="margin-top:14px"><b>Tariffs of this customer:</b>
            @foreach($tariffs as $t)<a class="wpill" style="text-decoration:none;margin:2px" href="{{ route('wms.tariff.rules', $t->id) }}">{{ $t->reference_no ?: '#' . $t->id }} · {{ $t->charge->name ?? '' }} · {{ $t->basis }}</a>@endforeach
          </div>
        @endif
      @endif
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-calc]'); if (!b) return;
  var r = document.getElementById('calc' + b.dataset.calc); if (!r) return;
  var open = r.style.display === 'none'; r.style.display = open ? '' : 'none'; b.textContent = open ? 'Hide' : 'Calculation';
});
</script>
@endsection
