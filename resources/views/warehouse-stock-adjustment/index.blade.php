@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = $currencyDecimals ?? 2;
    $m   = fn ($v) => number_format((float) $v, $dec);
@endphp
<style>
  .wa-f { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; padding:10px 14px; border-bottom:1px solid var(--line); }
  .wa-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .wa-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .wa-f button, .wa-f a.clr { height:34px; padding:0 14px; border-radius:9px; font-weight:600; font-size:.8rem; display:inline-flex; align-items:center; gap:4px; }
  .wa-f button { border:1px solid var(--accent); background:var(--accent); color:#fff; }
  .wa-f a.clr { border:1px solid #e3e7ef; background:#fff; color:#334155 !important; }
  .mz-kpi.bad b { color:var(--bad); }
  .wa-pg { padding:10px 14px; } .wa-pg nav { display:flex; justify-content:flex-end; } .wa-pg .pagination { margin:0; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Warehouse stock adjustment</h1><p>Add or remove warehouse stock per batch and expiry — a positive qty adds stock, a negative qty removes it</p></div>
        <div class="mz-right">
          <a href="{{ route('warehouse-stock-adjustment.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New adjustment</a>
          @include('partials.back-link', ['url' => url('/dashboard')])
        </div>
      </div>

      @if($msg = Session::get('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if($msg = Session::get('error'))<div class="mz-alert err">{{ $msg }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Adjustments</span><b>{{ number_format($totals['count']) }}</b><small>{{ ($from || $to || $whId || $search !== '') ? 'matching the filter' : 'all time' }}</small></div>
        @if($monthCount)
          <div class="mz-kpi"><span>This month</span><b>{{ number_format($monthCount) }}</b><small>{{ now()->format('F Y') }}</small></div>
        @endif
        @if($totals['in'] > 0)
          <div class="mz-kpi good"><span>Value added</span><b>{{ $m($totals['in']) }}</b><small>stock in, at cost</small></div>
        @endif
        @if($totals['out'] > 0)
          <div class="mz-kpi bad"><span>Value removed</span><b>{{ $m($totals['out']) }}</b><small>stock out, at cost</small></div>
        @endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form method="get" class="wa-f">
          <div><label>From</label><input type="date" name="from" value="{{ $from }}" class="fc"></div>
          <div><label>To</label><input type="date" name="to" value="{{ $to }}" class="fc"></div>
          <div><label>Warehouse</label>
            <select name="warehouse_id" class="fc" style="min-width:180px">
              <option value="">All warehouses</option>
              @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected($whId == $w->id)>{{ $w->name }}</option>@endforeach
            </select></div>
          <div><label>Search</label><input type="search" name="q" value="{{ $search }}" class="fc" placeholder="No, product or batch" style="width:220px"></div>
          <button type="submit"><i class="mdi mdi-filter-outline"></i> Filter</button>
          @if($from || $to || $whId || $search !== '')<a href="{{ route('warehouse-stock-adjustment.index') }}" class="clr">Clear</a>@endif
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>No</th><th>Date</th><th>Warehouse</th><th>By</th><th class="n">Lines</th><th class="n">Value in</th><th class="n">Value out</th><th class="n">Net</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse($adjustments as $a)
                @php $net = $a->value_in - $a->value_out; @endphp
                <tr>
                  <td><a href="{{ route('warehouse-stock-adjustment.view', $a->id) }}"><b>{{ $a->invoice_no }}</b></a></td>
                  <td>{{ sys_date($a->stock_date) }}</td>
                  <td>{{ $whNames[$a->warehouse_id] ?? '–' }}</td>
                  <td>{{ $userNames[$a->user_id] ?? '–' }}</td>
                  <td class="n">{{ $a->lines_count }}
                    <span class="mz-note">@if($a->lines_in){{ $a->lines_in }} in @endif @if($a->lines_out){{ $a->lines_in ? '· ' : '' }}{{ $a->lines_out }} out @endif</span></td>
                  <td class="n pos">{{ $a->value_in > 0 ? $m($a->value_in) : '–' }}</td>
                  <td class="n neg">{{ $a->value_out > 0 ? $m($a->value_out) : '–' }}</td>
                  <td class="n {{ $net < 0 ? 'neg' : '' }}">{{ $m($net) }}</td>
                  <td>@if((string) $a->status === '0')<span class="pill cancel">Cancelled</span>@else<span class="pill ok">Posted</span>@endif</td>
                  <td><a class="mz-btn" href="{{ route('warehouse-stock-adjustment.view', $a->id) }}"><i class="mdi mdi-eye-outline"></i> View</a></td>
                </tr>
              @empty
                <tr><td colspan="10" class="mz-empty">No stock adjustments found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($adjustments->hasPages())<div class="wa-pg">{{ $adjustments->links() }}</div>@endif
      </div>
    </div>
  </div>
</div>
@endsection
