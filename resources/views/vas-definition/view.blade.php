@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - WmsController@vasDef_view --}}
@include('partials.mz-style')
@php
  $vd = $vasDefinition;
  $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4), '0'), '.') ?: '0';
  $active = strtolower((string) $vd->status) === 'active';
@endphp
<style>
  .vdv-g { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); }
  .vdv-g div { padding:10px 16px; border-right:1px solid var(--line); }
  .vdv-g div:last-child { border-right:0; }
  .vdv-g span { display:block; font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .vdv-g b { display:block; font-size:.9rem; margin-top:2px; }
  .vdv-2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:10px; }
  .mz-tbl td.n, .mz-tbl th.n { text-align:right; }
  @media (max-width: 1000px) { .vdv-g, .vdv-2 { grid-template-columns:1fr 1fr; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $vd->code }} · {{ $vd->name }}</h1><p>VAS definition · {{ $vd->activity->name ?? 'no activity' }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('vas-definition.edit', $vd->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
          @include('partials.back-link', ['url' => route('vas-definition.list')])
        </div>
      </div>
      <div class="mz-card vdv-g">
        <div><span>Code</span><b>{{ $vd->code }}</b></div>
        <div><span>Location</span><b>{{ $vd->locationStore->name ?? '–' }}</b></div>
        <div><span>Activity</span><b>{{ $vd->activity->name ?? '–' }}</b></div>
        <div><span>Status</span><b>@if($active)<span class="pill ok">Active</span>@else<span class="pill cancel">{{ ucfirst($vd->status ?: 'Inactive') }}</span>@endif</b></div>
      </div>
      <div class="vdv-2">
        @foreach(['Consumed' => $vd->consumed, 'Produced' => $vd->produced] as $label => $items)
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>{{ $label }}</h3><small>{{ count($items) }} {{ count($items) == 1 ? 'item' : 'items' }}</small></div>
            <table class="mz-tbl">
              <thead><tr><th>Product</th><th>Unit</th><th class="n">Quantity</th></tr></thead>
              <tbody>
                @forelse($items as $it)
                  <tr><td>{{ $it->product->name ?? '–' }}</td><td>{{ $it->unit->name ?? '–' }}</td><td class="n">{{ $q($it->quantity) }}</td></tr>
                @empty
                  <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:16px">Nothing {{ strtolower($label) }}.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>
@endsection
