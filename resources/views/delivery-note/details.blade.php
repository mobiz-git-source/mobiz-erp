@extends('layouts.layout')
@section('content')
{{-- (2026-12-16) edit a delivery note before it is invoiced: date and note (MobizErpController@sales_dnDetails) --}}
@include('partials.mz-style')
<style>
  .dn-form { padding:16px; }
  .dn-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
  @media (max-width: 900px) { .dn-grid { grid-template-columns:minmax(0, 1fr); } }
  .dn-form label { display:block; font-size:.66rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
  .dn-form input[type=text], .dn-form input[type=date], .dn-form textarea { width:100%; border:1px solid var(--line); border-radius:8px; padding:8px 10px; font-size:.84rem; background:#fff; }
  .dn-form input[type=text], .dn-form input[type=date] { height:38px; }
  .dn-form .wide { grid-column:1 / -1; }
  .dn-facts { display:flex; flex-wrap:wrap; gap:18px; padding:14px 16px; border-bottom:1px solid var(--line); font-size:.82rem; }
  .dn-facts span { color:var(--muted); display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; }
  .dn-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .dn-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line); text-align:left; }
  .dn-tbl td { padding:7px 10px; border-bottom:1px solid #f1f3f8; }
  .dn-tbl .n { text-align:right; font-variant-numeric:tabular-nums; }
  .dn-hint { margin:0 16px 14px; padding:10px 12px; border-radius:10px; background:#f5f6ff; border:1px solid #e0e7ff; color:#3730a3; font-size:.8rem; line-height:1.5; }
  .dn-foot { display:flex; gap:10px; justify-content:flex-end; padding:12px 16px; border-top:1px solid var(--line); }
  .dn-foot .sv { height:38px; padding:0 22px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .dn-foot .cn { height:38px; padding:0 18px; border:1px solid var(--line); border-radius:9px; background:#fff; color:#374151; font-weight:700; font-size:.85rem; display:inline-flex; align-items:center; text-decoration:none; }
</style>
@php $sd = fn ($v) => $v ? sys_date(substr((string) $v, 0, 10)) : '–'; @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Delivery note {{ $dn->invoice_no }}</h1><p>Change the date or the note before it is invoiced{{ $dd ? ' (direct delivery: its goods receipt moves to the same date)' : '' }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('delivery-report/' . $dn->so_id . '/print') . '?dn=' . $dn->id }}" target="_blank"><i class="mdi mdi-printer-outline"></i> Print</a>
          @if($so)<a class="mz-hb" href="{{ url('sales-orders/' . $so->id) }}"><i class="mdi mdi-arrow-left"></i> {{ $so->invoice_no }}</a>@endif
        </div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif
      @if($why)<div class="mz-alert err">{{ $why }}</div>@endif

      <div class="mz-card">
        <div class="dn-facts">
          <div><span>Sales order</span>{{ $so->invoice_no ?? '–' }} · {{ $sd($so->in_date ?? null) }}</div>
          <div><span>Customer</span>{{ optional(optional($so)->customer)->name ?? '–' }}</div>
          @if($dd)<div><span>Goods receipt</span>{{ $grn->invoice_no ?? '–' }} · {{ $sd($grn->in_date ?? null) }}</div>@endif
          <div><span>Status</span>{{ $why ? ((int) $dn->status === 0 ? 'Cancelled' : 'Invoiced') : 'To invoice' }}</div>
        </div>
        <form method="POST" action="{{ route('delivery-note.details.save', $dn->id) }}" class="dn-form">
          @csrf
          <div class="dn-grid">
            <div><label for="in_date">Delivery date</label>
              <input type="date" id="in_date" name="in_date" required value="{{ old('in_date', substr((string) $dn->in_date, 0, 10)) }}"
                     min="{{ $minDate }}" max="{{ date('Y-m-d') }}" {{ $why ? 'disabled' : '' }}></div>
            @if($dd)
              <div><label for="ref_no">Supplier's delivery note no.</label>
                <input type="text" id="ref_no" name="ref_no" maxlength="100" value="{{ old('ref_no', $grn->ref_no ?? $dd->supplier_ref) }}" {{ $why ? 'disabled' : '' }}></div>
            @endif
            <div class="wide"><label for="narration">Note (printed for the customer)</label>
              <textarea id="narration" name="narration" rows="2" maxlength="500" {{ $why ? 'disabled' : '' }}>{{ old('narration', $dn->narration) }}</textarea></div>
          </div>
          @unless($why)
            <div class="dn-foot" style="margin:14px -16px -16px">
              <a class="cn" href="{{ $so ? url('sales-orders/' . $so->id) : url('deliveries') }}">Back</a>
              <button type="submit" class="sv">Save</button>
            </div>
          @endunless
        </form>
      </div>

      <div class="mz-card">
        <div class="mz-card-h"><h3>Delivered</h3><small>{{ $lines->count() }} line{{ $lines->count() === 1 ? '' : 's' }}</small></div>
        <table class="dn-tbl">
          <thead><tr><th>Item</th><th>Unit</th><th class="n">Qty</th></tr></thead>
          <tbody>
            @forelse($lines as $l)
              <tr><td>{{ $l->name }}@if($l->description)<br><small style="color:var(--muted)">{{ $l->description }}</small>@endif</td><td>{{ $l->unit }}</td><td class="n">{{ rtrim(rtrim(number_format((float) $l->qty, 3, '.', ''), '0'), '.') }}</td></tr>
            @empty
              <tr><td colspan="3" class="mz-empty">No lines.</td></tr>
            @endforelse
          </tbody>
        </table>
        <div class="dn-hint" style="margin-top:14px">
          The quantities are not changed here.
          @if($dd)
            To change them, <b>Undo</b> this direct delivery on the <a href="{{ route('direct-delivery.index') }}">Direct deliveries</a> list (the goods receipt and stock are reversed) and enter it again.
            Item descriptions: <a href="{{ route('direct-delivery.descriptions', $dd->id) }}">Edit descriptions</a>.
          @else
            To change them, cancel the delivery note on <a href="{{ route('deliveries', ['tab' => 'invoice']) }}">Deliveries &rsaquo; To invoice</a> (its pick list goes back to "To deliver") and make it again.
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
