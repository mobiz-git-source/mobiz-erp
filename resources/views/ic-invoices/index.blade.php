@extends('layouts.layout')
@section('content')
{{-- (2026-11-26) Inter-company invoices to this company: approve -> pending purchase here --}}
@include('partials.mz-style')
@php $fmtD = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d-M-Y') : '—'; @endphp
<style>
  .ii-tabs { display:flex; gap:6px; flex-wrap:wrap; padding:12px 14px; border-bottom:1px solid var(--line, #e6e8f0); }
  .ii-tab { border:1px solid var(--line, #e6e8f0); border-radius:999px; padding:6px 14px; font-size:.8rem; font-weight:800; color:#6b7280; text-decoration:none; background:#fff; }
  .ii-tab.on { background:var(--accent, #4f46e5); border-color:var(--accent, #4f46e5); color:#fff; }
  .ii-tab b { margin-left:4px; opacity:.8; }
  #iiT { width:100%; border-collapse:collapse; font-size:.84rem; }
  #iiT th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#6b7280; padding:9px 12px; border-bottom:1px solid var(--line, #e6e8f0); text-align:left; white-space:nowrap; }
  #iiT td { padding:9px 12px; border-bottom:1px solid #f2f3f7; }
  #iiT .n { text-align:right; font-variant-numeric:tabular-nums; }
  .ii-pill { border-radius:999px; padding:2px 9px; font-size:.68rem; font-weight:800; text-transform:uppercase; }
  .ii-pill.pending { background:#fff4e0; color:#b45309; } .ii-pill.approved { background:#e7f8ef; color:#047857; } .ii-pill.rejected { background:#fdecec; color:#b91c1c; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Inter-company invoices</h1><p>Invoices from the group's other companies to this company · approve to create the purchase here</p></div></div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif
      @if(!$ready)
        <div class="mz-alert warn">Not set up yet: Mobiz runs <b>group_company_v6.sql</b>.</div>
      @elseif($sellers->isEmpty())
        <div class="mz-alert">No company sends invoices to this one yet. In the group login: Consolidated reports › Inter-company trade › Who is who, choose the customer that stands for this company and the date from which its invoices come here.</div>
      @else
        <div class="mz-alert" style="font-size:.82rem">From: @foreach($sellers as $s)<b>{{ $s->name }}</b> (invoices from {{ $fmtD($s->from) }}@if(!$s->supplier_id), <span style="color:#b91c1c">your supplier for it is not set</span>@endif)@if(!$loop->last) · @endif @endforeach</div>
      @endif
      <div class="mz-card" style="overflow:hidden">
        <div class="ii-tabs">
          @foreach(['pending' => 'To approve', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l)
            <a class="ii-tab {{ $tab === $k ? 'on' : '' }}" href="?tab={{ $k }}">{{ $l }}<b>{{ $count[$k] }}</b></a>
          @endforeach
        </div>
        <div class="table-responsive"><table id="iiT">
          <thead><tr><th>From</th><th>Their invoice</th><th>Date</th><th class="n">Before VAT</th><th class="n">VAT</th><th class="n">Total</th><th>Status</th><th>Purchase here</th><th></th></tr></thead>
          <tbody>
          @forelse($rows as $g)
            @php $st = $g->ic->status ?? 'pending'; $p = $g->ic && $g->ic->purchase_id ? ($purchases[$g->ic->purchase_id] ?? null) : null; @endphp
            <tr>
              <td><b>{{ $g->seller->name }}</b></td>
              <td>{{ $g->invoice_no }}</td>
              <td>{{ $fmtD($g->in_date) }}</td>
              <td class="n">{{ number_format((float) $g->grand_total - (float) $g->total_tax, 2) }}</td>
              <td class="n">{{ number_format((float) $g->total_tax, 2) }}</td>
              <td class="n"><b>{{ number_format((float) $g->grand_total, 2) }}</b></td>
              <td><span class="ii-pill {{ $st }}">{{ $st === 'pending' ? 'to approve' : $st }}</span>@if($st === 'rejected' && $g->ic->reason)<div style="font-size:.74rem;color:#6b7280">{{ $g->ic->reason }}</div>@endif</td>
              <td>@if($p)<a href="{{ (int) $p->status === 1 ? route('warehouse-purchase.view-confirm', $p->id) : route('warehouse-purchase.view', $p->id) }}">{{ $p->invoice_no }}</a> <span style="font-size:.74rem;color:#6b7280">{{ (int) $p->status === 1 ? 'to confirm' : 'confirmed' }}</span>@else — @endif</td>
              <td><a class="mz-btn" href="{{ route('ic-invoices.show', $g->id) }}">{{ $st === 'pending' && $canApprove ? 'Check & approve' : 'Open' }}</a></td>
            </tr>
          @empty
            <tr><td colspan="9" class="text-center text-muted p-4">Nothing here.</td></tr>
          @endforelse
          </tbody>
        </table></div>
      </div>
    </div>
  </div>
</div>
@endsection
