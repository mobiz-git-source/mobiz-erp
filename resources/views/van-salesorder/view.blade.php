@extends('layouts.layout')
@section('content')
{{-- (2026-12-01) sales order: everything about one order on one page - header, customer, lines with delivered /
     invoiced / pending, totals, and its pick lists, delivery notes and invoices --}}
@include('partials.mz-style')
@php
  $f = fn ($v) => number_format((float) $v, $dec);
  $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
  $d = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d-M-Y') : '—';
  $g = fn ($k) => $o->{$k} ?? null;

  // status of the order, from its own flags and documents
  $cancelled = (int) $o->status === 0;
  $closed = (int) ($o->close_status ?? 0) === 1;
  $dnOpen = $dns->first(fn ($x) => (int) ($x->status ?? 1) === 1 && (int) ($x->convert_to_sale ?? 0) === 0);
  $dnDone = $dns->first(fn ($x) => (int) ($x->status ?? 1) === 1 && (int) ($x->convert_to_sale ?? 0) === 1);
  if ($cancelled) { $st = ['Cancelled', 'bad']; }
  elseif ($closed) { $st = ['Closed', 'mute']; }
  elseif ($dnOpen) { $st = ['Delivered, to invoice', 'amber']; }
  elseif ($dnDone) { $st = ['Part invoiced', 'blue']; }
  elseif ($pickLists->count() || (int) ($o->convert_to_picklist ?? 0) === 1) { $st = ['On a pick list', 'blue']; }
  else { $st = ['Waiting for a pick list', 'amber']; }

  $tq = $lines->sum('quantity'); $dq = 0; $iq = 0; $pendV = 0;
  foreach ($lines as $l) {
    $dq += min((float) ($l->approved_quantity ?? 0), (float) $l->quantity);
    $iq += min((float) ($l->invoiced_quantity ?? 0), (float) $l->quantity);
    if ((float) $l->quantity > 0) $pendV += max((float) $l->quantity - (float) ($l->invoiced_quantity ?? 0), 0) / (float) $l->quantity * (float) $l->amount;
  }
  $fill = $tq > 0 ? round($iq / $tq * 100) : 0;
  $typeLabel = function ($l) {
    if ((int) $l->product_type === 2) return ['FOC', 'blue'];
    if ((int) $l->product_type === 3) return ['Change', 'amber'];
    return null;
  };
  $addr = $customer ? trim(implode(', ', array_filter([$customer->address ?? null, $customer->Building ?? null, $customer->Flat_no ?? null]))) : '';
@endphp
<style>
  .so-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px; margin-bottom:12px; }
  .so-kv { padding:12px 14px; }
  .so-kv h4 { margin:0 0 8px; font-size:.7rem; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); font-weight:700; }
  .so-kv dl { margin:0; display:grid; grid-template-columns:auto 1fr; gap:5px 14px; font-size:.84rem; }
  .so-kv dt { color:var(--muted); font-weight:500; white-space:nowrap; }
  .so-kv dd { margin:0; font-weight:600; overflow-wrap:anywhere; }
  .so-cust { font-size:1rem; font-weight:700; margin-bottom:2px; }
  .so-pill { display:inline-block; padding:2px 10px; border-radius:999px; font-size:.72rem; font-weight:700; vertical-align:middle; }
  .so-pill.bad { background:#fee2e2; color:#b91c1c; } .so-pill.amber { background:#fef3c7; color:#92400e; }
  .so-pill.blue { background:#e0e7ff; color:#3730a3; } .so-pill.good { background:#dcfce7; color:#166534; }
  .so-pill.mute { background:#f1f5f9; color:#475569; }
  .mz-hero .so-pill { background:rgba(255,255,255,.2); color:#fff; margin-left:8px; }
  .so-bar { height:6px; background:#eef0f6; border-radius:4px; overflow:hidden; margin-top:6px; }
  .so-bar i { display:block; height:100%; background:#4f46e5; }
  .so-tot { display:grid; grid-template-columns:1fr auto; gap:5px 24px; font-size:.86rem; max-width:340px; margin-left:auto; padding:12px 14px; }
  .so-tot span { color:var(--muted); } .so-tot b { text-align:right; }
  .so-tot .gt { font-size:1rem; border-top:1px solid var(--line); padding-top:6px; }
  .so-docs { display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px; margin-top:12px; }
  .so-docs ul { list-style:none; margin:0; padding:6px 14px 12px; }
  .so-docs li { display:flex; justify-content:space-between; gap:10px; padding:7px 0; border-bottom:1px solid #f1f2f6; font-size:.83rem; }
  .so-docs li:last-child { border-bottom:none; }
  .so-docs .none { color:var(--muted); font-size:.82rem; padding:10px 0; }
  .so-pend { color:#b45309; font-weight:700; } .so-zero { color:var(--muted); }
  .so-desc { display:block; font-size:.72rem; color:var(--muted); }
  .so-narr { padding:12px 14px; font-size:.85rem; white-space:pre-line; }
  @media print { .mz-hero .mz-right, .main-panel .navbar, .so-next { display:none !important; } }
  .so-next { display:flex; align-items:center; gap:10px; flex-wrap:wrap; padding:10px 14px; margin-bottom:12px; border-radius:12px; background:#eef2ff; border:1px solid #e0e7ff; color:#3730a3; font-size:.85rem; font-weight:600; }
  .so-next > i { font-size:1.2rem; } .so-next span { flex:1; min-width:220px; } .so-next .mz-btn { height:32px; }
  .so-tl { list-style:none; margin:0; padding:10px 16px 14px; }
  .so-tl li { position:relative; padding:0 0 12px 22px; font-size:.83rem; }
  .so-tl li:before { content:""; position:absolute; left:5px; top:6px; width:9px; height:9px; border-radius:50%; background:var(--accent, #4f46e5); }
  .so-tl li:after { content:""; position:absolute; left:9px; top:17px; bottom:-2px; width:1px; background:#e3e7ef; }
  .so-tl li:last-child:after { display:none; }
  .so-tl li.bad:before { background:#dc2626; } .so-tl li.good:before { background:#16a34a; } .so-tl li.mute:before { background:#94a3b8; }
  .so-tl b { font-weight:700; } .so-tl small { display:block; color:var(--muted); font-size:.74rem; }
  dialog.so-dlg { --accent:var(--mz-accent, #4f46e5); border:0; border-radius:14px; padding:0; width:min(440px, 94vw); box-shadow:0 30px 80px rgba(15,23,42,.35); }
  dialog.so-dlg::backdrop { background:rgba(15,23,42,.45); }
  .so-dlg .so-dh { padding:14px 18px; background:var(--accent, #4f46e5); color:#fff; font-weight:700; }
  .so-dlg .so-db { padding:16px 18px; font-size:.86rem; color:#334155; line-height:1.5; }
  .so-dlg .so-df { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Sales order {{ $o->invoice_no }} <span class="so-pill">{{ $st[0] }}</span></h1>
          <p>{{ $d($o->in_date) }}@if($customer) · {{ $customer->name }}@endif @if($salesman) · {{ $salesman }}@endif</p>
        </div>
        <div class="mz-right">
          @include('partials.back-link', ['url' => route('sales-orders')])
          @if($state['can_edit'] ?? false)
            <a href="{{ route('sales-orders.edit', $o->id) }}" class="mz-hb"><i class="mdi mdi-pencil"></i> Change</a>
          @endif
          <a href="{{ route('sales-order.create', ['copy' => $o->id]) }}" class="mz-hb" title="A new order with the same customer and lines"><i class="mdi mdi-content-copy"></i> Copy</a>
          <a href="{{ route('sales-quotes.create', ['kind' => 'proforma', 'order' => $o->id]) }}" class="mz-hb" title="A proforma invoice with this order's customer and lines"><i class="mdi mdi-file-document-arrow-right-outline"></i> Proforma</a>
          <a href="{{ url('van-salesorder/' . $o->id . '/print') }}" target="_blank" class="mz-hb"><i class="mdi mdi-printer"></i> Print</a>
          @if($state['can_close'] ?? false)
            <button type="button" class="mz-hb" data-so-act="close"><i class="mdi mdi-lock-outline"></i> Close</button>
          @endif
          @if($state['can_cancel'] ?? false)
            <button type="button" class="mz-hb" data-so-act="cancel"><i class="mdi mdi-close-circle-outline"></i> Cancel</button>
          @endif
        </div>
      </div>

      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = Session::get('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if($m = Session::get('info'))<div class="mz-alert">{{ $m }}</div>@endif
      @php
        // (2026-12-05) what happens next to this order, with the screen that does it
        $next = null;
        if (!$cancelled && !$closed) {
          if ($st[0] === 'Waiting for a pick list') $next = ['Next: put it on a pick list for the warehouse.', url('sales-order-pending'), 'Make a pick list'];
          elseif ($st[0] === 'On a pick list') $next = ['Next: deliver it. The delivery note is made from the pick list.', url('delivery-note'), 'Delivery notes'];
          elseif ($st[0] === 'Delivered, to invoice') $next = ['Next: confirm the invoice for what was delivered.', url('confirmation-invoice'), 'Invoice confirmation'];
          elseif ($pendV > 0.004) $next = ['Part invoiced: ' . $code . ' ' . $f($pendV) . ' still to deliver. Pick the rest from Sales Backorders, or close the order if it will not be delivered.', url('sales-backorders'), 'Sales backorders'];
        }
      @endphp
      @if($next)
        <div class="so-next"><i class="mdi mdi-arrow-right-circle"></i><span>{{ $next[0] }}</span><a href="{{ $next[1] }}" class="mz-btn pri">{{ $next[2] }}</a></div>
      @endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Order value</span><b>{{ $code }} {{ $f($o->grand_total) }}</b><small>{{ $lines->count() }} line(s) · qty {{ $q($tq) }}</small></div>
        <div class="mz-kpi"><span>Delivered</span><b>{{ $q($dq) }}</b><small>of {{ $q($tq) }} ordered</small></div>
        <div class="mz-kpi good"><span>Invoiced</span><b>{{ $q($iq) }}</b><small>{{ $fill }}% of the order</small><div class="so-bar"><i style="width:{{ min(100, $fill) }}%"></i></div></div>
        <div class="mz-kpi amber"><span>Still to invoice</span><b>{{ $code }} {{ $f($cancelled || $closed ? 0 : $pendV) }}</b><small>{{ $cancelled ? 'order cancelled' : ($closed ? 'order closed' : 'value not invoiced yet') }}</small></div>
      </div>

      <div class="so-grid">
        <div class="mz-card so-kv">
          <h4>Customer</h4>
          @if($customer)
            <div class="so-cust">{{ $customer->name }}</div>
            <dl>
              @if($customer->code ?? null)<dt>Code</dt><dd>{{ $customer->code }}</dd>@endif
              @if($customer->trn ?? null)<dt>TRN</dt><dd>{{ $customer->trn }}</dd>@endif
              @if($addr)<dt>Address</dt><dd>{{ $addr }}</dd>@endif
              @if($customer->contact_number ?? null)<dt>Phone</dt><dd>{{ $customer->contact_number }}</dd>@endif
              @if($customer->email ?? null)<dt>Email</dt><dd>{{ $customer->email }}</dd>@endif
              <dt>Credit</dt><dd>{{ ($customer->credit_days ?? 0) ? $customer->credit_days . ' days' : 'Cash' }}@if((float) ($customer->credit_limit ?? 0) > 0) · limit {{ $f($customer->credit_limit) }}@endif</dd>
            </dl>
          @else
            <div class="so-zero">No customer</div>
          @endif
        </div>
        <div class="mz-card so-kv">
          <h4>Order</h4>
          <dl>
            <dt>Order no</dt><dd>{{ $o->invoice_no }}</dd>
            <dt>Date</dt><dd>{{ $d($o->in_date) }}@if($g('in_time')) {{ substr($o->in_time, 0, 5) }}@endif</dd>
            @if($g('customer_order_no'))<dt>Customer PO</dt><dd>{{ $o->customer_order_no }}@if($g('customer_order_date')) · {{ $d($o->customer_order_date) }}@endif</dd>@endif
            @if($g('scheduled_date') || $g('schedule_date'))<dt>Delivery date</dt><dd>{{ $d($g('scheduled_date') ?: $g('schedule_date')) }}</dd>@endif
            @if($g('delivery_location'))<dt>Deliver to</dt><dd>{{ $o->delivery_location }}</dd>@endif
            <dt>Status</dt><dd><span class="so-pill {{ $st[1] }}">{{ $st[0] }}</span></dd>
          </dl>
        </div>
        <div class="mz-card so-kv">
          <h4>Sales</h4>
          <dl>
            <dt>Sales executive</dt><dd>{{ $salesman ?: '—' }}</dd>
            @if($van)<dt>Van</dt><dd>{{ $van }}</dd>@endif
            <dt>Currency</dt><dd>{{ $code ?: '—' }}@if($g('currency_id') && (float) $g('exchange_rate') > 0 && (float) $g('exchange_rate') != 1) · rate {{ rtrim(rtrim(number_format((float) $o->exchange_rate, 6), '0'), '.') }}@endif</dd>
            <dt>VAT</dt><dd>{{ in_array(strtolower((string) $g('if_vat')), ['0', 'no', 'novat', 'no vat'], true) ? 'No VAT' : 'With VAT' }}</dd>
            @if($createdBy)<dt>Entered by</dt><dd>{{ $createdBy }}</dd>@endif
            @if($g('created_at'))<dt>Entered on</dt><dd>{{ \Carbon\Carbon::parse($o->created_at)->format('d-M-Y H:i') }}</dd>@endif
          </dl>
        </div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Items</h3><small>Delivered = picked and delivered · Pending = ordered, not invoiced yet</small></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead>
              <tr>
                <th class="no">#</th><th>Product</th><th>Unit</th>
                <th class="n">Ordered</th><th class="n">Delivered</th><th class="n">Invoiced</th><th class="n">Pending</th>
                <th class="n">Rate</th><th class="n">Discount</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Amount</th>
              </tr>
            </thead>
            <tbody>
              @forelse($lines as $i => $l)
                @php
                  $pend = max((float) $l->quantity - (float) ($l->invoiced_quantity ?? 0), 0);
                  $tl = $typeLabel($l);
                  $lineClosed = (int) ($l->close_status ?? 0) === 1;
                @endphp
                <tr>
                  <td class="no">{{ $i + 1 }}</td>
                  <td class="wrap">
                    <b>{{ $l->p_name ?? ('#' . $l->item_id) }}</b>
                    @if($tl) <span class="so-pill {{ $tl[1] }}">{{ $tl[0] }}</span>@endif
                    @if($lineClosed) <span class="so-pill mute">Closed</span>@endif
                    @if($l->p_code ?? null)<span class="so-desc">{{ $l->p_code }}</span>@endif
                    @if($l->description ?? null)<span class="so-desc">{{ $l->description }}</span>@endif
                  </td>
                  <td>{{ $l->u_name ?? '—' }}</td>
                  <td class="n">{{ $q($l->quantity) }}</td>
                  <td class="n">{{ $q($l->approved_quantity ?? 0) }}</td>
                  <td class="n">{{ $q($l->invoiced_quantity ?? 0) }}</td>
                  <td class="n {{ $pend > 0 && !$cancelled && !$closed && !$lineClosed ? 'so-pend' : 'so-zero' }}">{{ $q($pend) }}</td>
                  <td class="n">{{ $f($l->mrp ?? $l->rate) }}</td>
                  <td class="n">{{ (float) ($l->prodiscount ?? 0) ? $f($l->prodiscount) : '—' }}</td>
                  <td class="n">{{ $f($l->taxable ?? 0) }}</td>
                  <td class="n">{{ $f($l->tax_amt ?? 0) }}</td>
                  <td class="n"><b>{{ $f($l->amount) }}</b></td>
                </tr>
              @empty
                <tr><td colspan="12" class="mz-empty">No items on this order.</td></tr>
              @endforelse
            </tbody>
            @if($lines->count())
            <tfoot>
              <tr>
                <td></td><td>Total</td><td></td>
                <td class="n">{{ $q($tq) }}</td><td class="n">{{ $q($dq) }}</td><td class="n">{{ $q($iq) }}</td>
                <td class="n">{{ $q(max($tq - $iq, 0)) }}</td>
                <td></td><td class="n">{{ $f($lines->sum('prodiscount')) }}</td>
                <td class="n">{{ $f($lines->sum('taxable')) }}</td><td class="n">{{ $f($lines->sum('tax_amt')) }}</td>
                <td class="n">{{ $f($lines->sum('amount')) }}</td>
              </tr>
            </tfoot>
            @endif
          </table>
        </div>
        <div class="so-tot">
          <span>Total</span><b>{{ $f($o->total) }}</b>
          @if((float) $o->discount)<span>Discount</span><b>- {{ $f($o->discount) }}</b>@endif
          @if((float) ($o->other_charge ?? 0))<span>Other charges</span><b>{{ $f($o->other_charge) }}</b>@endif
          <span>VAT</span><b>{{ $f($o->total_tax) }}</b>
          @if((float) $o->round_off)<span>Round off</span><b>{{ $f($o->round_off) }}</b>@endif
          <span class="gt">Grand total</span><b class="gt">{{ $code }} {{ $f($o->grand_total) }}</b>
        </div>
      </div>

      @if($g('narration'))
        <div class="mz-card" style="margin-top:12px"><div class="mz-card-h"><h3>Narration</h3></div><div class="so-narr">{{ $o->narration }}</div></div>
      @endif

      <div class="so-docs">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Pick lists</h3><small>{{ $pickLists->count() }}</small></div>
          <ul>
            @forelse($pickLists as $pl)
              <li><a href="{{ url('picklist/' . $pl->id . '/view') }}"><b>{{ $pl->invoice_no }}</b></a>
                  <span>{{ $d($pl->in_date) }} · {{ $pl->n }} line(s) · {{ (int) $pl->min_status === 1 ? 'delivered' : ((int) $pl->max_status === 1 ? 'part delivered' : 'picking') }}</span></li>
            @empty
              <li class="none">Not on a pick list yet.</li>
            @endforelse
          </ul>
        </div>
        <div class="mz-card">
          <div class="mz-card-h"><h3>Delivery notes</h3><small>{{ $dns->count() }}</small></div>
          <ul>
            @forelse($dns as $dn)
              @php $dnSt = (int) ($dn->status ?? 1) === 0 ? 'cancelled' : ((int) ($dn->convert_to_sale ?? 0) === 1 ? 'invoiced' : 'to invoice'); @endphp
              {{-- (2026-12-16) the number opens the delivery note itself (it opened the "make a DN" form of the pick list with
                   that number, often another company's); Edit = date / note before it is invoiced --}}
              <li>@if($dnSt !== 'cancelled')<a href="{{ url('delivery-report/' . $o->id . '/print') . '?dn=' . $dn->id }}" target="_blank" title="Open the delivery note"><b>{{ $dn->invoice_no ?? ('DN #' . $dn->id) }}</b></a>@else<b>{{ $dn->invoice_no ?? ('DN #' . $dn->id) }}</b>@endif
                  @if($dnSt === 'to invoice') <a href="{{ route('delivery-note.details', $dn->id) }}" style="font-size:.75rem;margin-left:4px">Edit</a>@endif
                  <span>{{ $d($dn->in_date ?? $dn->created_at ?? null) }} · <span class="so-pill {{ $dnSt === 'cancelled' ? 'bad' : ($dnSt === 'invoiced' ? 'good' : 'amber') }}">{{ $dnSt }}</span></span></li>
            @empty
              <li class="none">No delivery note yet.</li>
            @endforelse
          </ul>
        </div>
        <div class="mz-card">
          <div class="mz-card-h"><h3>Invoices</h3><small>{{ $invoices->count() }}</small></div>
          <ul>
            @forelse($invoices as $inv)
              <li><a href="{{ url('invoice-view/' . $inv->id) }}"><b>{{ $inv->invoice_no }}</b></a>
                  <span>{{ $d($inv->in_date) }} · {{ $f($inv->grand_total) }}@if((int) $inv->status === 0) · <span class="so-pill bad">cancelled</span>@endif</span></li>
            @empty
              <li class="none">Not invoiced yet.</li>
            @endforelse
          </ul>
        </div>
      </div>

      @php
        // (2026-12-05) the order's history: its documents and what was done to it, oldest first
        $tl = collect();
        $ts = fn ($date, $time = null) => $date ? \Carbon\Carbon::parse(substr((string) $date, 0, 10) . ' ' . ($time ? substr((string) $time, 0, 8) : '00:00:00')) : null;
        $tl->push(['at' => $o->created_at ? \Carbon\Carbon::parse($o->created_at) : $ts($o->in_date, $g('in_time')), 't' => 'Order taken', 's' => trim(($createdBy ? 'by ' . $createdBy : '') . ($salesman ? ' · sales executive ' . $salesman : '')), 'c' => '']);
        foreach ($pickLists as $pl) $tl->push(['at' => $ts($pl->in_date), 't' => 'Pick list ' . $pl->invoice_no, 's' => $pl->n . ' line(s)', 'c' => '']);
        foreach ($dns as $dn) $tl->push(['at' => $ts($dn->in_date ?? null) ?? ($dn->created_at ? \Carbon\Carbon::parse($dn->created_at) : null), 't' => 'Delivery note ' . ($dn->invoice_no ?? ('#' . $dn->id)), 's' => (int) ($dn->status ?? 1) === 0 ? 'cancelled' : ((int) ($dn->convert_to_sale ?? 0) === 1 ? 'invoiced' : 'delivered, to invoice'), 'c' => (int) ($dn->status ?? 1) === 0 ? 'bad' : '']);
        foreach ($invoices as $inv) $tl->push(['at' => $ts($inv->in_date), 't' => 'Invoice ' . $inv->invoice_no, 's' => $code . ' ' . $f($inv->grand_total) . ((int) $inv->status === 0 ? ' · cancelled' : ''), 'c' => (int) $inv->status === 0 ? 'bad' : 'good']);
        foreach ($history ?? [] as $h) {
          if ($h->event === 'Created') continue;
          $tl->push(['at' => $h->created_at ? \Carbon\Carbon::parse($h->created_at) : $ts($h->date, $h->time), 't' => 'Order ' . strtolower($h->event), 's' => trim(($h->user ? 'by ' . $h->user : '') . ($h->note ? ' · ' . $h->note : '')), 'c' => in_array($h->event, ['Cancelled'], true) ? 'bad' : (in_array($h->event, ['Closed'], true) ? 'mute' : '')]);
        }
        $tl = $tl->filter(fn ($e) => $e['at'])->sortBy(fn ($e) => $e['at']->timestamp)->values();
      @endphp
      <div class="mz-card" style="margin-top:12px">
        <div class="mz-card-h"><h3>History</h3><small>{{ $tl->count() }} event(s)</small></div>
        <ul class="so-tl">
          @foreach($tl as $e)
            <li class="{{ $e['c'] }}"><b>{{ $e['t'] }}</b> <span style="color:var(--muted)">· {{ $e['at']->format('d-M-Y') }}{{ $e['at']->format('H:i') !== '00:00' ? ' ' . $e['at']->format('H:i') : '' }}</span>@if($e['s'])<small>{{ $e['s'] }}</small>@endif</li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</div>
@if(($state['can_close'] ?? false) || ($state['can_cancel'] ?? false))
<dialog class="so-dlg" id="soDlg">
  <form method="post" id="soDlgForm">
    @csrf
    <div class="so-dh" id="soDlgT"></div>
    <div class="so-db" id="soDlgB"></div>
    <div class="so-df">
      <button type="button" class="mz-btn" onclick="document.getElementById('soDlg').close()">Keep it</button>
      <button type="submit" class="mz-btn pri" id="soDlgGo"></button>
    </div>
  </form>
</dialog>
<script>
document.querySelectorAll('[data-so-act]').forEach(function (b) {
  b.addEventListener('click', function () {
    var close = b.dataset.soAct === 'close';
    document.getElementById('soDlgForm').action = @json(url('sales-orders/' . $o->id)) + '/' + b.dataset.soAct;
    document.getElementById('soDlgT').textContent = (close ? 'Close ' : 'Cancel ') + @json($o->invoice_no) + '?';
    document.getElementById('soDlgB').textContent = close
      ? 'What has not been invoiced will not be delivered, and the order leaves the open lists and backorders. Invoices already made stay as they are.'
      : 'The order is cancelled and leaves every list. It has no pick list, delivery note or invoice yet, so nothing else changes.';
    document.getElementById('soDlgGo').textContent = close ? 'Close the order' : 'Cancel the order';
    document.getElementById('soDlg').showModal();
  });
});
</script>
@endif
@endsection
