{{-- Pick plan: where each reserved quantity sits. Needs $plan (from wms_pickPlan). --}}
@php $fq = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0'; @endphp
<div class="mz-scroll">
  <table class="mz-tbl">
    <thead><tr><th>Warehouse</th><th>Bin</th><th>Item</th><th>COO</th><th>BoE</th><th>Batch</th><th>Expiry</th><th>Pallet</th><th class="n">Reserved</th><th class="n">Picked</th></tr></thead>
    <tbody>
      @forelse($plan as $r)
        <tr>
          <td>{{ $r->warehouse ?: '—' }}</td>
          <td><b>{{ $r->bin }}</b></td>
          <td>{{ $r->item }}@if($r->serial)<div class="wl-sub">{{ $r->serial }}</div>@endif</td>
          <td>{{ $r->coo }}</td><td>{{ $r->be_number }}</td><td>{{ $r->batch }}</td>
          <td>{{ $r->expiry ? sys_date($r->expiry) : '' }}</td><td>{{ $r->pallet }}</td>
          <td class="n"><b>{{ $fq($r->qty) }}</b></td>
          <td class="n">@if($r->picked === null)<span class="wl-sub">—</span>@else<span class="wpill {{ $r->picked + 0.0005 >= $r->qty ? 'ok' : 'warn' }}">{{ $fq($r->picked) }}</span>@endif</td>
        </tr>
      @empty
        <tr><td colspan="10" class="mz-empty">Nothing reserved.</td></tr>
      @endforelse
    </tbody>
    @if($plan->count() > 1)
      <tfoot><tr><th colspan="8">Total</th><th class="n">{{ $fq($plan->sum('qty')) }}</th><th class="n">{{ $plan->whereNotNull('picked')->count() ? $fq($plan->sum('picked')) : '' }}</th></tr></tfoot>
    @endif
  </table>
</div>
