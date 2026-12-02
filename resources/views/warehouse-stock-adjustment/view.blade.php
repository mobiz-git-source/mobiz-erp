@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = $currencyDecimals ?? 2;
    $m   = fn ($v) => number_format((float) $v, $dec);
    $q   = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.') ?: '0';
    $in  = $details->filter(fn ($d) => $d->quantity > 0);
    $out = $details->filter(fn ($d) => $d->quantity < 0);
    $valIn  = $in->sum(fn ($d) => abs($d->total));
    $valOut = $out->sum(fn ($d) => abs($d->total));
@endphp
<style>
  .mz-kpi.bad b { color:var(--bad); }
  .pill.in { background:var(--good-soft); color:var(--good); } .pill.out { background:var(--bad-soft); color:var(--bad); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $adjustment->invoice_no }} &middot; {{ $warehouseName ?? 'Warehouse' }}</h1>
          <p>Warehouse stock adjustment &middot; {{ sys_date($adjustment->stock_date) }} &middot; by {{ $userName ?? '–' }}
             @if($adjustment->created_at) &middot; saved {{ sys_date($adjustment->created_at) }} {{ \Carbon\Carbon::parse($adjustment->created_at)->format('H:i') }}@endif</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('warehouse-stock-adjustment.create') }}" class="mz-hb"><i class="mdi mdi-plus"></i> New</a>
          @include('partials.back-link', ['url' => route('warehouse-stock-adjustment.index')])
        </div>
      </div>

      @if($msg = Session::get('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if($msg = Session::get('error'))<div class="mz-alert err">{{ $msg }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Lines</span><b>{{ $details->count() }}</b><small>{{ $in->count() }} in · {{ $out->count() }} out</small></div>
        @if($valIn > 0)<div class="mz-kpi good"><span>Value added</span><b>{{ $m($valIn) }}</b><small>stock in</small></div>@endif
        @if($valOut > 0)<div class="mz-kpi bad"><span>Value removed</span><b>{{ $m($valOut) }}</b><small>stock out</small></div>@endif
        <div class="mz-kpi"><span>Net value</span><b>{{ $m($valIn - $valOut) }}</b><small>at cost</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Lines</h3><input type="search" class="mz-search" id="waSearch" placeholder="Search product or batch…"></div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="waTable">
            <thead><tr><th class="no">#</th><th>Product</th><th>Unit</th><th>Batch</th><th>Expiry</th><th></th><th class="n">Qty</th><th class="n">Cost</th><th class="n">Value</th></tr></thead>
            <tbody>
              @forelse($details as $i => $d)
                @php $isIn = $d->quantity >= 0; @endphp
                <tr data-text="{{ strtolower(($productNames[$d->product_id] ?? '') . ' ' . $d->batch_code) }}">
                  <td class="no">{{ $i + 1 }}</td>
                  <td class="wrap">{{ $productNames[$d->product_id] ?? ('Item #' . $d->product_id) }}</td>
                  <td>{{ $unitNames[$d->unit_id] ?? '–' }}</td>
                  <td>{{ $d->batch_code ?: '–' }}</td>
                  <td>{{ $d->expiry ? sys_date($d->expiry) : '–' }}</td>
                  <td><span class="pill {{ $isIn ? 'in' : 'out' }}">{{ $isIn ? 'In' : 'Out' }}</span></td>
                  <td class="n {{ $isIn ? 'pos' : 'neg' }}">{{ $isIn ? '+' : '' }}{{ $q($d->quantity) }}</td>
                  <td class="n">{{ $m($d->rate) }}</td>
                  <td class="n {{ $isIn ? '' : 'neg' }}">{{ $m($isIn ? abs($d->total) : -abs($d->total)) }}</td>
                </tr>
              @empty
                <tr><td colspan="9" class="mz-empty">This adjustment has no lines.</td></tr>
              @endforelse
            </tbody>
            @if($details->count())
              <tfoot><tr><td colspan="8">Net value</td><td class="n">{{ $m($valIn - $valOut) }}</td></tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
  document.getElementById('waSearch').addEventListener('input', function () {
    var s = this.value.trim().toLowerCase();
    document.querySelectorAll('#waTable tbody tr[data-text]').forEach(function (tr) {
      tr.style.display = !s || tr.dataset.text.indexOf(s) !== -1 ? '' : 'none';
    });
  });
</script>
@endsection
