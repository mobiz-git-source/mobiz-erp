@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .pk-print { display:none; }
  @media print {
    @page { size:A4 landscape; margin:10mm 12mm; }
    body * { visibility:hidden !important; }
    .pk-print, .pk-print * { visibility:visible !important; }
    .pk-print { display:block !important; position:absolute; left:0; top:0; width:100%; font-family:Arial, Helvetica, sans-serif; color:#111; font-size:9.5pt; }
    .pk-print * { box-sizing:border-box; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    .pk-co { display:flex; justify-content:space-between; align-items:center; gap:20px; padding-bottom:8px; border-bottom:3px solid #1f2937; }
    .pk-co-name { font-size:15pt; font-weight:800; margin:0 0 2px; }
    .pk-co-addr { font-size:8.5pt; color:#444; white-space:pre-line; line-height:1.35; }
    .pk-logo img { max-height:2.1cm; max-width:5.5cm; object-fit:contain; }
    .pk-title { display:flex; justify-content:space-between; align-items:flex-end; margin:12px 0 10px; }
    .pk-doc { font-size:17pt; font-weight:800; letter-spacing:.12em; }
    .pk-docno { display:inline-block; margin-top:3px; padding:2px 10px; border:1.5px solid #111; border-radius:4px; font-size:11pt; font-weight:700; letter-spacing:.04em; }
    .pk-info { border-collapse:collapse; font-size:9pt; }
    .pk-info td { padding:3px 8px; border:1px solid #bbb; }
    .pk-info td.pk-k { background:#f1f3f6; color:#444; font-size:7.5pt; font-weight:700; text-transform:uppercase; letter-spacing:.04em; width:90px; }
    .pk-info td.pk-v { min-width:150px; font-weight:600; }
    .pk-grid { width:100%; border-collapse:collapse; }
    .pk-grid th { background:#1f2937; color:#fff; font-size:7.5pt; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:6px; border:1px solid #1f2937; text-align:left; }
    .pk-grid td { padding:6px; border:1px solid #9ca3af; vertical-align:middle; font-size:9.5pt; }
    .pk-info td { font-size:9pt; }
    .pk-grid tbody tr:nth-child(even) td { background:#f7f8fa; }
    .pk-grid .pk-r { text-align:right; } .pk-grid .pk-c { text-align:center; }
    .pk-grid .pk-bin { font-weight:800; font-size:10.5pt; }
    .pk-grid .pk-qty { font-weight:800; font-size:10.5pt; }
    .pk-grid .pk-box { width:62px; } .pk-grid .pk-tick { width:30px; }
    .pk-grid .pk-tick span { display:inline-block; width:13px; height:13px; border:1.5px solid #111; border-radius:2px; }
    .pk-grid tfoot td { font-weight:800; background:#eef0f4; border-top:2px solid #1f2937; }
    .pk-grid tr { page-break-inside:avoid; } .pk-grid thead { display:table-header-group; }
    .pk-sign { display:grid; grid-template-columns:repeat(3,1fr); gap:28px; margin-top:30px; }
    .pk-sign div { font-size:8.5pt; color:#444; text-transform:uppercase; letter-spacing:.04em; font-weight:700; }
    .pk-sign span { display:block; border-bottom:1px solid #111; height:30px; margin-top:4px; }
    .pk-foot { margin-top:14px; font-size:7.5pt; color:#666; display:flex; justify-content:space-between; }
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Picklist {{ $master->invoice_no }}</h1>
          <p>{{ optional(optional($outbound)->customer)->name }}{{ $outbound ? ' · outbound ' . $outbound->doc_number : '' }} · {{ sys_date($master->created_at) }} — the quantities below are reserved in these bins</p></div>
        <div class="mz-right">
          @include('partials.back-link', ['url' => route('picklist.index')])
          <button type="button" class="mz-hb" onclick="window.print()"><i class="mdi mdi-printer"></i> Print</button>
          @if(!$picking)
            <a href="{{ route('picklist.create-picking', $master->id) }}" class="mz-hb solid"><i class="mdi mdi-cart"></i> Start picking</a>
          @else
            <a href="{{ route($picking->status === 'Complete' ? 'picking.view' : 'picking.edit', $picking->id) }}" class="mz-hb solid">{{ $picking->status === 'Complete' ? 'Picking (complete)' : 'Continue picking' }}</a>
          @endif
        </div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
      <div class="mz-kpis">
        <div class="mz-kpi"><span>Lines</span><b>{{ $plan->count() }}</b></div>
        <div class="mz-kpi"><span>Bins</span><b>{{ $plan->pluck('bin')->unique()->count() }}</b></div>
        <div class="mz-kpi"><span>Reserved qty</span><b>{{ rtrim(rtrim(number_format($plan->sum('qty'), 3), '0'), '.') }}</b></div>
        <div class="mz-kpi"><span>Status</span><b>{{ !$picking ? 'Reserved' : ($picking->status === 'Complete' ? 'Picked' : 'Picking') }}</b></div>
      </div>
      <div class="mz-card" style="overflow:hidden">@include('wms.partials-pickplan')</div>
    </div>

    {{-- print-only pick sheet --}}
    <div class="pk-print">
      @php $logo = !empty($store->logo) ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $store->logo : null; @endphp
      <div class="pk-co">
        <div>
          <div class="pk-co-name">{{ $store->name ?? '' }}</div>
          <div class="pk-co-addr">{{ $store->address ?? '' }}</div>
        </div>
        @if($logo)<div class="pk-logo"><img src="{{ $logo }}" alt=""></div>@endif
      </div>
      <div class="pk-title">
        <div><div class="pk-doc">PICK LIST</div><div class="pk-docno">{{ $master->invoice_no }}</div></div>
        <table class="pk-info">
          <tr><td class="pk-k">Customer</td><td class="pk-v">{{ optional(optional($outbound)->customer)->name ?? '—' }}</td><td class="pk-k">Picklist date</td><td class="pk-v">{{ sys_date($master->created_at) }}</td></tr>
          <tr><td class="pk-k">Outbound</td><td class="pk-v">{{ $outbound->doc_number ?? '—' }}</td><td class="pk-k">Reference</td><td class="pk-v">{{ $outbound->reference_no ?? '' }}</td></tr>
          <tr><td class="pk-k">Lines / bins</td><td class="pk-v">{{ $plan->count() }} / {{ $plan->pluck('bin')->unique()->count() }}</td><td class="pk-k">Total qty</td><td class="pk-v">{{ rtrim(rtrim(number_format($plan->sum('qty'), 3), '0'), '.') }}</td></tr>
        </table>
      </div>
      <table class="pk-grid">
        <thead><tr><th class="pk-c">#</th><th>Warehouse</th><th>Bin</th><th>Item</th><th>COO</th><th>BoE</th><th>Batch</th><th>Expiry</th><th>Pallet</th><th class="pk-r">Qty to pick</th><th class="pk-r">Picked</th><th class="pk-c">✓</th></tr></thead>
        <tbody>
          @foreach($plan as $i => $r)
            <tr>
              <td class="pk-c">{{ $i + 1 }}</td><td>{{ $r->warehouse }}</td><td class="pk-bin">{{ $r->bin }}</td><td>{{ $r->item }}</td>
              <td>{{ $r->coo }}</td><td>{{ $r->be_number }}</td><td>{{ $r->batch }}</td><td>{{ $r->expiry ? sys_date($r->expiry) : '' }}</td><td>{{ $r->pallet }}</td>
              <td class="pk-r pk-qty">{{ rtrim(rtrim(number_format($r->qty, 3), '0'), '.') }}</td><td class="pk-box"></td><td class="pk-c pk-tick"><span></span></td>
            </tr>
          @endforeach
        </tbody>
        <tfoot><tr><td colspan="9" class="pk-r">Total</td><td class="pk-r">{{ rtrim(rtrim(number_format($plan->sum('qty'), 3), '0'), '.') }}</td><td></td><td></td></tr></tfoot>
      </table>
      <div class="pk-sign"><div>Picked by<span></span></div><div>Checked by<span></span></div><div>Date / time<span></span></div></div>
      <div class="pk-foot"><span>Printed {{ sys_date(now()) }} {{ now()->format('H:i') }} by {{ Auth::user()->name ?? '' }}</span><span>{{ $master->invoice_no }}</span></div>
    </div>
  </div>
</div>
@endsection
