{{-- (2026-11-23) Active / closed production orders: 100 per page, search and dates (was every order in one page).
     Needs: $production (paginator of production_order_master + product_name, location_name), $closed (0 / 1). --}}
@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .po-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line, #eef0f4); }
  .po-f input { height:34px; border:1px solid var(--line, #e5e7eb); border-radius:8px; padding:0 10px; font-size:.82rem; }
  .po-f input[type=search] { width:260px; max-width:100%; }
  .po-f button { height:34px; border:0; border-radius:8px; background:var(--accent); color:#fff; font-weight:700; font-size:.8rem; padding:0 14px; }
  .po-f a { font-size:.8rem; }
  .po-pg { padding:10px 14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; font-size:.8rem; color:var(--muted); }
  .po-pg .pagination { margin:0; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $closed ? 'Closed Production Orders' : 'Active Production Orders' }}</h1>
          <p><a href="{{ url($closed ? 'production-order/list/active' : 'production-order/list/deactive') }}">{{ $closed ? 'Show active orders' : 'Show closed orders' }}</a></p></div>
        <div class="mz-right"><a class="mz-hb solid" href="{{ url('production-order/create') }}"><i class="mdi mdi-plus"></i> New</a></div>
      </div>
      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = Session::get('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <form class="po-f" method="GET">
          <input type="search" name="q" value="{{ request('q') }}" placeholder="Production no or product">
          <input type="date" name="from" value="{{ request('from') }}" title="From date">
          <input type="date" name="to" value="{{ request('to') }}" title="To date">
          <button type="submit"><i class="mdi mdi-magnify"></i> Search</button>
          @if(request('q') || request('from') || request('to'))<a href="{{ url()->current() }}">Clear</a>@endif
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>Date</th><th>Production No</th><th>Product</th><th class="n">Qty</th><th>Location</th><th></th></tr></thead>
            <tbody>
              @forelse($production as $bm)
                <tr>
                  <td>{{ $bm->in_date ? sys_date($bm->in_date) : '' }}</td>
                  <td><b>{{ $bm->invoice_no }}</b></td>
                  <td>{{ $bm->product_name }}</td>
                  <td class="n">{{ $bm->quantity }}</td>
                  <td>{{ $bm->location_name }}</td>
                  <td class="n">
                    <a class="mz-btn" href="{{ url('production-order.view', $bm->id) }}"><i class="mdi mdi-eye"></i> View</a>
                    @if($closed)
                      <a class="mz-btn" href="{{ url('production-order.open', $bm->id) }}">Open</a>
                    @else
                      <a class="mz-btn warn" href="{{ url('production-order.close', $bm->id) }}">Close</a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="mz-empty">No {{ $closed ? 'closed' : 'active' }} production orders{{ request('q') || request('from') || request('to') ? ' for this search' : '' }}.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="po-pg">
          <span>{{ $production->total() ? 'Showing ' . $production->firstItem() . '–' . $production->lastItem() . ' of ' . number_format($production->total()) : '' }}</span>
          @if($production->hasPages()){{ $production->links('pagination::bootstrap-4') }}@endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
