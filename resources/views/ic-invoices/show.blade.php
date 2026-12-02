@extends('layouts.layout')
@section('content')
{{-- (2026-11-26) One inter-company invoice: match the seller's products to ours, approve (pending purchase) or reject --}}
@include('partials.mz-style')
@php
  $st = $g->ic->status ?? 'pending';
  $open = $st === 'pending' && $canApprove;
  $how = ['saved' => 'used before', 'barcode' => 'same barcode', 'code' => 'same code', 'name' => 'same name'];
  $unitsJs = $units->map(fn ($us) => $us->map(fn ($u) => ['id' => (int) $u->unit, 'name' => $u->name, 'base' => $u->base_unit === 'YES'])->values());
@endphp
<style>
  #icL { width:100%; border-collapse:collapse; font-size:.84rem; }
  #icL th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#6b7280; padding:9px 10px; border-bottom:1px solid var(--line, #e6e8f0); text-align:left; white-space:nowrap; }
  #icL td { padding:8px 10px; border-bottom:1px solid #f2f3f7; vertical-align:top; }
  #icL .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  #icL select { height:34px; border:1px solid var(--line, #e6e8f0); border-radius:8px; padding:0 8px; background:#fff; max-width:100%; }
  #icL .pr { min-width:240px; } #icL .un { min-width:110px; }
  .ic-how { display:inline-block; margin-top:3px; font-size:.68rem; font-weight:800; border-radius:999px; padding:1px 7px; background:#eef2ff; color:#3730a3; }
  .ic-how.none { background:#fff4e0; color:#b45309; }
  .ic-sum { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width:800px) { .ic-sum { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .ic-sum div { background:#fff; border:1px solid var(--line, #e6e8f0); border-radius:12px; padding:10px 14px; }
  .ic-sum span { display:block; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#6b7280; }
  .ic-act { display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:12px 14px; border-top:1px solid var(--line, #e6e8f0); }
  .ic-act input[type=text] { height:36px; border:1px solid var(--line, #e6e8f0); border-radius:8px; padding:0 10px; min-width:280px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>{{ $g->invoice_no }} · from {{ $g->seller->name }}</h1><p>Inter-company invoice of {{ \Carbon\Carbon::parse($g->in_date)->format('d-M-Y') }} · becomes a purchase here from <b>{{ $supplierName ?? 'the supplier not set' }}</b></p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('ic-invoices.index') }}">← All</a></div></div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif
      @if($st === 'rejected')<div class="mz-alert err">Rejected{{ $g->ic->reason ? ': ' . $g->ic->reason : '' }}.</div>@endif
      @if($purchase)
        <div class="mz-alert ok">Purchase <b>{{ $purchase->invoice_no }}</b> created{{ (int) $purchase->status === 1 ? ' and waiting for confirmation' : ' and confirmed' }}.
          @if((int) $purchase->status === 1)<a href="{{ route('warehouse-purchase.view-confirm', $purchase->id) }}"><b>Confirm it now →</b></a>@else<a href="{{ route('warehouse-purchase.view', $purchase->id) }}">Open</a>@endif</div>
      @endif
      @if($st === 'pending' && !$canApprove)<div class="mz-alert">You can look, but approving needs the menu "Approve inter-company invoices" or the company admin.</div>@endif

      <div class="ic-sum">
        <div><span>Lines</span><b>{{ $lines->count() }}</b></div>
        <div><span>Before VAT</span><b>{{ number_format($lines->sum('net'), $dec) }}</b></div>
        <div><span>VAT</span><b>{{ number_format($lines->sum('vat'), $dec) }}</b></div>
        <div><span>Total</span><b>{{ number_format($lines->sum('gross'), $dec) }}</b></div>
      </div>

      <form class="mz-card" style="overflow:hidden" method="POST" action="{{ route('ic-invoices.approve', $g->id) }}" id="icForm">
        @csrf
        <div class="table-responsive"><table id="icL">
          <thead><tr><th>Their product</th><th class="n">Qty</th><th>Their unit</th><th class="n">Rate</th><th class="n">VAT</th><th class="n">Total</th><th>Your product</th><th>Your unit</th></tr></thead>
          <tbody>
          @foreach($lines as $l)
            @php $sp = old('line.' . $l->id . '.product', $l->to_product); $su = old('line.' . $l->id . '.unit', $l->to_unit); @endphp
            <tr>
              <td><b>{{ html_entity_decode((string) $l->product_name, ENT_QUOTES) }}</b><div style="font-size:.72rem;color:#6b7280">{{ $l->product_code }}</div></td>
              <td class="n">{{ rtrim(rtrim(number_format((float) $l->quantity, 3), '0'), '.') }}</td>
              <td>{{ $l->unit_name }}</td>
              <td class="n">{{ number_format($l->unit_rate, $dec) }}</td>
              <td class="n">{{ number_format($l->vat, $dec) }}</td>
              <td class="n"><b>{{ number_format($l->gross, $dec) }}</b></td>
              <td class="pr">
                <select name="line[{{ $l->id }}][product]" class="icP" data-line="{{ $l->id }}" {{ $open ? '' : 'disabled' }}>
                  <option value="">— choose —</option>
                  @foreach($products as $p)<option value="{{ $p->id }}" {{ (int) $sp === (int) $p->id ? 'selected' : '' }}>{{ html_entity_decode($p->name, ENT_QUOTES) }}{{ $p->code ? ' · ' . $p->code : '' }}</option>@endforeach
                </select>
                @if($open)<div><span class="ic-how {{ $l->how ? '' : 'none' }}">{{ $l->how ? 'matched: ' . $how[$l->how] : 'choose' }}</span></div>@endif
              </td>
              <td class="un"><select name="line[{{ $l->id }}][unit]" class="icU" id="icU{{ $l->id }}" data-sel="{{ $su }}" {{ $open ? '' : 'disabled' }}></select></td>
            </tr>
          @endforeach
          </tbody>
        </table></div>
        @if($open)
        <div class="ic-act">
          <button type="submit" class="mz-btn primary" style="height:36px" id="icOk"><i class="mdi mdi-check"></i> Approve: create the purchase</button>
          <span style="font-size:.8rem;color:#6b7280">The purchase is created pending, dated {{ \Carbon\Carbon::parse($g->in_date)->format('d-M-Y') }}, reference {{ $g->invoice_no }}; the matches are remembered for next time.</span>
        </div>
        @endif
      </form>

      @if($open)
      <form class="mz-card ic-act" style="margin-top:12px" method="POST" action="{{ route('ic-invoices.reject', $g->id) }}" onsubmit="return confirm('Reject this invoice?')">
        @csrf
        <input type="text" name="reason" maxlength="500" required placeholder="Reason, e.g. quantity or price not agreed">
        <button type="submit" class="mz-btn" style="height:36px;color:#b91c1c"><i class="mdi mdi-close"></i> Reject</button>
      </form>
      @elseif($st === 'rejected' && $canApprove)
      <form method="POST" action="{{ route('ic-invoices.reopen', $g->id) }}" style="margin-top:12px">@csrf<button class="mz-btn">Look at it again (back to To approve)</button></form>
      @endif
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var U = {!! json_encode($unitsJs) !!};
  function fill(sel, pid, want) {
    var us = U[pid] || [], h = '';
    us.forEach(function (u) { h += '<option value="' + u.id + '"' + ((want ? +want === u.id : u.base) ? ' selected' : '') + '>' + $('<div>').text(u.name).html() + (u.base ? ' (base)' : '') + '</option>'; });
    sel.innerHTML = h || '<option value="">—</option>';
  }
  document.querySelectorAll('.icP').forEach(function (p) {
    var u = document.getElementById('icU' + p.dataset.line);
    fill(u, p.value, u.dataset.sel);
    $(p).on('change', function () { fill(u, p.value, null); });   // jQuery: also fires when select2 changes it
  });
  if ($.fn.select2) $('.icP:not([disabled])').select2({ width: '100%' });
  var f = document.getElementById('icForm');
  if (f) f.addEventListener('submit', function (e) {
    var miss = Array.prototype.slice.call(document.querySelectorAll('.icP')).filter(function (p) { return !p.value; }).length;
    if (miss) { e.preventDefault(); alert(miss + ' line(s) without your product: choose them first.'); return; }
    var b = document.getElementById('icOk'); b.disabled = true; b.textContent = 'Creating…';
  });
})();
</script>
@endsection
