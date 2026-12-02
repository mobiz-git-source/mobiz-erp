@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $C = \App\Http\Controllers\FreightForwardingController::class;
  $fq = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';
  $sell = $charges->sum(fn ($c) => $c->qty * $c->sell_rate * $c->ex_rate); $cost = $charges->sum(fn ($c) => $c->qty * $c->cost_rate * $c->ex_rate);
  $unbilled = $charges->filter(fn ($c) => !$c->job_order_id && $c->sell_rate > 0)->count();
  $stCls = ['booked' => '', 'in_transit' => 'info', 'arrived' => 'warn', 'customs' => 'warn', 'cleared' => 'info', 'delivered' => 'ok', 'closed' => 'ok', 'cancelled' => 'bad'];
  $order = array_keys($C::STATUSES); $pos = array_search($s->status, $order);
  $rows = $charges->count() ? $charges : collect();
  $svc = array_filter(explode(',', (string) $s->services));
  $kv = function ($k, $val) { return $val === null || $val === '' ? '' : '<div><span>' . e($k) . '</span><b>' . nl2br(e($val)) . '</b></div>'; };
@endphp
<style>
  .ff-grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:10px 18px; }
  @media (max-width:1000px) { .ff-grid { grid-template-columns:repeat(2, minmax(0,1fr)); } }
  .ff-grid div span { display:block; font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .ff-grid div b { font-size:.84rem; font-weight:600; }
  .ff-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:14px 16px; margin-bottom:14px; }
  .ff-card h3 { font-size:.9rem; font-weight:800; margin:0 0 12px; display:flex; justify-content:space-between; align-items:center; gap:8px; }
  .ff-track { display:flex; gap:0; margin:2px 0 16px; overflow-x:auto; }
  .ff-track div { flex:1; min-width:86px; text-align:center; font-size:.68rem; font-weight:700; color:#94a3b8; position:relative; padding-top:18px; }
  .ff-track div::before { content:''; position:absolute; top:5px; left:50%; width:12px; height:12px; margin-left:-6px; border-radius:50%; background:#e2e8f0; z-index:1; }
  .ff-track div::after { content:''; position:absolute; top:10px; left:-50%; width:100%; height:2px; background:#e2e8f0; }
  .ff-track div:first-child::after { display:none; }
  .ff-track div.done { color:var(--accent); } .ff-track div.done::before, .ff-track div.done::after { background:var(--accent); }
  .ff-tl { list-style:none; margin:0; padding:0; } .ff-tl li { display:grid; grid-template-columns:120px 1fr; gap:10px; padding:7px 0; border-bottom:1px dashed var(--line); font-size:.8rem; }
  .ff-tl li:last-child { border:0; } .ff-tl small { color:var(--muted); }
  .ff-ch { width:100%; border-collapse:separate; border-spacing:0; }
  .ff-ch th { background:#f8f9fc; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:8px 6px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .ff-ch td { padding:5px 6px; border-bottom:1px solid #f1f3f8; font-size:.8rem; vertical-align:middle; }
  .ff-ch .fc { width:100%; height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 7px; font-size:.78rem; background:#fff; }
  .ff-ch .n, .ff-ch .n .fc { text-align:right; }
  .ff-ch input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; } .ff-ch input[type=number] { -moz-appearance:textfield; }
  .ff-ch tr.billed td { background:#f6fbf8; } .ff-ch tr.billed .fc { background:#f6fbf8; color:#475569; }
  .ff-ch tfoot td { font-weight:800; background:#f3f4fa; padding:9px 6px; }
  .ff-two { display:grid; grid-template-columns:minmax(0,1.3fr) minmax(0,1fr); gap:14px; } @media (max-width:1000px) { .ff-two { grid-template-columns:1fr; } }
  .ff-mini { display:flex; gap:6px; flex-wrap:wrap; align-items:flex-end; } .ff-mini .fc { height:34px; border:1px solid #e3e7ef; border-radius:8px; padding:0 8px; font-size:.8rem; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $s->job_no }} <span class="wpill {{ $stCls[$s->status] ?? '' }}" style="vertical-align:middle;font-size:.7rem">{{ $C::STATUSES[$s->status] ?? $s->status }}</span></h1>
          <p>{{ $C::MODES[$s->mode] ?? '' }} · {{ $C::DIRECTIONS[$s->direction] ?? '' }} · {{ $s->customer }} · {{ $s->pol ?: '?' }} → {{ $s->pod ?: '?' }}</p></div>
        <div class="mz-right">
          @include('partials.back-link', ['url' => route('ff.index')])
          <a href="{{ route('ff.edit', $s->id) }}" class="mz-hb"><i class="mdi mdi-pencil"></i> Edit</a>
          @if(in_array($s->direction, ['import', 'transshipment']) && (!$svc || in_array('warehousing', $svc) || $asn))
            <form method="POST" action="{{ route('ff.asn', $s->id) }}" style="display:inline">@csrf<button class="mz-hb" type="submit"><i class="mdi mdi-warehouse"></i> {{ $asn ? 'ASN ' . $asn->doc_number : 'Receive into warehouse' }}</button></form>
          @endif
          @if($unbilled)<form method="POST" action="{{ route('ff.bill', $s->id) }}" style="display:inline" onsubmit="return confirm('Create a job order for {{ $unbilled }} unbilled sell line(s)?')">@csrf<button class="mz-hb solid" type="submit"><i class="mdi mdi-cash"></i> Bill {{ $unbilled }} charge(s)</button></form>@endif
        </div>
      </div>
      @include('freight.nav')

      <div class="ff-track">
        @foreach(array_slice($C::STATUSES, 0, 7, true) as $k => $l)<div class="{{ $s->status !== 'cancelled' && array_search($k, $order) <= $pos ? 'done' : '' }}">{{ $l }}</div>@endforeach
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Sell</span><b>{{ number_format($sell, $dec) }}</b></div>
        <div class="mz-kpi"><span>Cost</span><b>{{ number_format($cost, $dec) }}</b></div>
        <div class="mz-kpi"><span>Profit</span><b style="color:{{ $sell - $cost < 0 ? '#b91c1c' : '#047857' }}">{{ number_format($sell - $cost, $dec) }}</b></div>
        <div class="mz-kpi"><span>Margin</span><b>{{ $sell > 0 ? round(($sell - $cost) / $sell * 100, 1) . '%' : '—' }}</b></div>
        @if($s->chargeable_weight)<div class="mz-kpi"><span>{{ $s->mode === 'sea_lcl' ? 'W/M' : 'Chargeable kg' }}</span><b>{{ $fq($s->chargeable_weight) }}</b></div>@endif
      </div>

      <div class="ff-card">
        <h3>Shipment <span class="wl-act">
          @foreach(['job' => 'Job sheet', 'booking' => 'Booking confirmation', 'arrival' => 'Arrival notice', 'do' => 'Delivery order', 'house' => $L['house'] . ' draft'] as $k => $l)
            <a class="mz-btn" target="_blank" href="{{ route('ff.print', [$s->id, $k]) }}"><i class="mdi mdi-printer"></i> {{ $l }}</a>
          @endforeach
        </span></h3>
        <div class="ff-grid">
          {!! $kv('Customer ref', $s->customer_ref) !!}{!! $kv('Incoterm', $s->incoterm) !!}{!! $kv('Freight', $s->freight_terms ? ucfirst($s->freight_terms) : null) !!}
          {!! $kv('Services', collect($svc)->map(fn ($x) => $C::SERVICES[$x] ?? $x)->implode(', ')) !!}
          {!! $kv($L['carrier'], $s->carrier) !!}{!! $kv($L['vessel'] . ' / ' . $L['voyage'], trim($s->vessel . ' ' . $s->voyage)) !!}{!! $kv($L['master'], $s->mbl_no) !!}{!! $kv($L['house'], $s->hbl_no) !!}
          {!! $kv('Booking no', $s->booking_no) !!}{!! $kv('Agent', $s->agent) !!}{!! $kv('Place of receipt', $s->place_of_receipt) !!}{!! $kv($L['pol'], $s->pol) !!}
          {!! $kv($L['pod'], $s->pod) !!}{!! $kv('Place of delivery', $s->place_of_delivery) !!}
          {!! $kv('ETD / ATD', trim(($s->etd ? sys_date($s->etd) : '') . ($s->atd ? ' / ' . sys_date($s->atd) : ''))) !!}
          {!! $kv('ETA / ATA', trim(($s->eta ? sys_date($s->eta) : '') . ($s->ata ? ' / ' . sys_date($s->ata) : ''))) !!}
          {!! $kv('Commodity', $s->commodity) !!}{!! $kv('HS code', $s->hs_code) !!}
          {!! $kv('Packages', $s->packages ? $fq($s->packages) . ' ' . $s->package_type : null) !!}{!! $kv('Gross weight', $s->gross_weight ? $fq($s->gross_weight) . ' kg' : null) !!}
          {!! $kv('Volume', $s->volume_cbm ? $fq($s->volume_cbm) . ' cbm' : null) !!}{!! $kv('Cargo value', $s->cargo_value ? number_format($s->cargo_value, 2) . ' ' . $s->cargo_currency : null) !!}
          {!! $kv('DG / temperature', trim(($s->dangerous_goods ? 'Dangerous goods ' : '') . ($s->temperature ?? ''))) !!}
          {!! $kv('Bill of Entry', trim($s->boe_no . ($s->boe_date ? ' · ' . sys_date($s->boe_date) : ''))) !!}{!! $kv('Delivery order', $s->do_no) !!}{!! $kv('Free days', $s->free_days) !!}
        </div>
        <div class="ff-grid" style="margin-top:12px;grid-template-columns:repeat(3,minmax(0,1fr))">
          {!! $kv('Shipper', $s->shipper) !!}{!! $kv('Consignee', $s->consignee) !!}{!! $kv('Notify party', $s->notify_party) !!}
        </div>
        @if($s->remarks)<div class="mz-note" style="margin-top:10px">{{ $s->remarks }}</div>@endif
      </div>

      @if($containers->count())
        <div class="ff-card"><h3>Containers / trailers ({{ $containers->count() }})</h3>
          <table class="mz-tbl"><thead><tr><th>Container</th><th>Type</th><th>Seal</th><th class="n">Packages</th><th class="n">Gross kg</th><th class="n">CBM</th></tr></thead><tbody>
            @foreach($containers as $c)<tr><td><b>{{ $c->container_no }}</b></td><td>{{ $c->size_type }}</td><td>{{ $c->seal_no }}</td><td class="n">{{ $c->packages ? $fq($c->packages) : '' }}</td><td class="n">{{ $c->gross_weight ? $fq($c->gross_weight) : '' }}</td><td class="n">{{ $c->volume_cbm ? $fq($c->volume_cbm) : '' }}</td></tr>@endforeach
          </tbody></table>
        </div>
      @endif

      <form class="ff-card" method="POST" action="{{ route('ff.charges', $s->id) }}" id="chForm">
        @csrf
        <h3>Charges — cost &amp; sell <span class="wl-act"><button type="button" class="mz-btn" id="chAdd"><i class="mdi mdi-plus"></i> Add line</button><button type="submit" class="mz-btn primary"><i class="mdi mdi-content-save"></i> Save charges</button></span></h3>
        <div class="mz-scroll">
          <table class="ff-ch" id="chTbl">
            <thead><tr><th style="min-width:170px">Charge</th><th style="min-width:150px">Description</th><th>Basis</th><th class="n">Qty</th><th>Cur</th><th class="n">Ex rate</th><th class="n">Sell rate</th><th class="n">Sell</th><th class="n">Cost rate</th><th class="n">Cost</th><th style="min-width:130px">Vendor</th><th class="n">Profit</th><th></th></tr></thead>
            <tbody>
              @foreach($rows->count() ? $rows : collect([(object) ['id' => '', 'charge_id' => '', 'description' => '', 'basis' => 'shipment', 'qty' => 1, 'currency' => '', 'ex_rate' => 1, 'sell_rate' => '', 'cost_rate' => '', 'vendor' => '', 'job_order_id' => null]]) as $i => $c)
                @php $b = (bool) $c->job_order_id; @endphp
                <tr class="{{ $b ? 'billed' : '' }}">
                  <td><input type="hidden" name="ch[{{ $i }}][id]" value="{{ $c->id }}">
                    <select class="fc" name="ch[{{ $i }}][charge_id]" {{ $b ? 'disabled' : '' }}><option value="">—</option>@foreach($chargeList as $cl)<option value="{{ $cl->id }}" {{ (string) $c->charge_id === (string) $cl->id ? 'selected' : '' }}>{{ $cl->name }}</option>@endforeach</select>
                    @if($b)<div class="wl-sub" style="margin-top:2px"><span class="wpill ok">billed · {{ $jobs[$c->job_order_id] ?? '' }}</span></div>@endif</td>
                  <td><input class="fc" name="ch[{{ $i }}][description]" value="{{ $c->description }}" {{ $b ? 'readonly' : '' }}></td>
                  <td><select class="fc" name="ch[{{ $i }}][basis]" {{ $b ? 'disabled' : '' }}>@foreach(['shipment', 'container', 'kg', 'cbm', 'wm', 'pkg', 'day'] as $bs)<option {{ ($c->basis ?: 'shipment') === $bs ? 'selected' : '' }}>{{ $bs }}</option>@endforeach</select></td>
                  <td class="n" style="width:70px"><input class="fc q" type="number" step="any" min="0" name="ch[{{ $i }}][qty]" value="{{ (float) $c->qty }}" {{ $b ? 'readonly' : '' }}></td>
                  <td style="width:62px"><input class="fc" name="ch[{{ $i }}][currency]" value="{{ $c->currency }}" placeholder="AED" {{ $b ? 'readonly' : '' }}></td>
                  <td class="n" style="width:70px"><input class="fc x" type="number" step="any" min="0" name="ch[{{ $i }}][ex_rate]" value="{{ (float) $c->ex_rate ?: 1 }}" {{ $b ? 'readonly' : '' }}></td>
                  <td class="n" style="width:90px"><input class="fc sr" type="number" step="any" min="0" name="ch[{{ $i }}][sell_rate]" value="{{ $c->sell_rate !== '' ? (float) $c->sell_rate : '' }}" {{ $b ? 'readonly' : '' }}></td>
                  <td class="n sa"></td>
                  <td class="n" style="width:90px"><input class="fc cr" type="number" step="any" min="0" name="ch[{{ $i }}][cost_rate]" value="{{ $c->cost_rate !== '' ? (float) $c->cost_rate : '' }}" {{ $b ? 'readonly' : '' }}></td>
                  <td class="n ca"></td>
                  <td><input class="fc" name="ch[{{ $i }}][vendor]" value="{{ $c->vendor }}" placeholder="line / airline / transporter" {{ $b ? 'readonly' : '' }}></td>
                  <td class="n pa"></td>
                  <td>@unless($b)<button type="button" class="mz-btn" data-del>×</button>@endunless</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot><tr><td colspan="7">Total (local currency)</td><td class="n" id="tS"></td><td></td><td class="n" id="tC"></td><td></td><td class="n" id="tP"></td><td></td></tr></tfoot>
          </table>
        </div>
        <div class="wl-sub" style="margin-top:6px">Amounts are qty × rate × exchange rate. Sell lines with a charge are billed through a job order (VAT and ledger posting happen on the invoice); billed lines are locked.</div>
      </form>

      <div class="ff-two">
        <div class="ff-card"><h3>Milestones</h3>
          <form method="POST" action="{{ route('ff.event', $s->id) }}" class="ff-mini" style="margin-bottom:10px">
            @csrf
            <select class="fc" name="event" required>@foreach(array_keys($C::EVENTS) as $e)<option>{{ $e }}</option>@endforeach</select>
            <input class="fc" type="datetime-local" name="event_at" value="{{ now()->format('Y-m-d\TH:i') }}" required>
            <input class="fc" name="location" placeholder="Location" style="width:130px">
            <input class="fc" name="remarks" placeholder="Remarks" style="flex:1;min-width:120px">
            <button class="mz-btn primary" type="submit">Add</button>
          </form>
          <ul class="ff-tl">
            @forelse($events as $e)<li><small>{{ sys_date($e->event_at) }} {{ \Carbon\Carbon::parse($e->event_at)->format('H:i') }}</small><div><b>{{ $e->event }}</b>{{ $e->location ? ' · ' . $e->location : '' }}@if($e->remarks)<div class="wl-sub">{{ $e->remarks }}</div>@endif</div></li>
            @empty<li><small></small><div class="wl-sub">No milestones yet.</div></li>@endforelse
          </ul>
        </div>
        <div class="ff-card"><h3>Documents</h3>
          <form method="POST" action="{{ route('ff.doc.upload', $s->id) }}" enctype="multipart/form-data" class="ff-mini" style="margin-bottom:10px">
            @csrf
            <select class="fc" name="doc_type">@foreach($C::DOC_TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
            <input class="fc" type="file" name="file" required style="flex:1;min-width:150px;padding-top:5px">
            <button class="mz-btn primary" type="submit">Attach</button>
          </form>
          <ul class="ff-tl">
            @forelse($docs as $d)<li><small>{{ $C::DOC_TYPES[$d->doc_type] ?? $d->doc_type }}</small><div style="display:flex;justify-content:space-between;gap:8px"><a class="lnk" style="color:var(--accent);font-weight:700" target="_blank" href="{{ route('ff.doc', [$s->id, $d->id]) }}">{{ $d->original_name ?: basename($d->file_path) }}</a>
              <form method="POST" action="{{ route('ff.doc.delete', [$s->id, $d->id]) }}" onsubmit="return confirm('Remove this document?')">@csrf<button class="mz-btn" type="submit" style="height:24px">×</button></form></div></li>
            @empty<li><small></small><div class="wl-sub">No documents attached.</div></li>@endforelse
          </ul>
          @if($s->extracted_text)<details style="margin-top:8px"><summary class="wl-sub" style="cursor:pointer">Text read from the uploaded document</summary><pre style="white-space:pre-wrap;font-size:.7rem;max-height:240px;overflow:auto;background:#f8f9fc;padding:8px;border-radius:8px">{{ $s->extracted_text }}</pre></details>@endif
        </div>
      </div>

      @if(!$charges->whereNotNull('job_order_id')->count())
        <form method="POST" action="{{ route('ff.destroy', $s->id) }}" onsubmit="return confirm('Delete shipment {{ $s->job_no }}?')" style="text-align:right">@csrf<button class="mz-btn" type="submit" style="color:#dc2626">Delete shipment</button></form>
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var tb = document.querySelector('#chTbl tbody'), DEC = {{ (int) $dec }}, n = tb.rows.length;
  function num(e) { return parseFloat((e && e.value) || 0) || 0; }
  function f(v) { return v.toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); }
  function calc() {
    var S = 0, C = 0;
    Array.prototype.forEach.call(tb.rows, function (tr) {
      var q = num(tr.querySelector('.q')), x = num(tr.querySelector('.x')) || 1, s = q * num(tr.querySelector('.sr')) * x, c = q * num(tr.querySelector('.cr')) * x;
      tr.querySelector('.sa').textContent = s ? f(s) : ''; tr.querySelector('.ca').textContent = c ? f(c) : '';
      var p = tr.querySelector('.pa'); p.textContent = (s || c) ? f(s - c) : ''; p.style.color = s - c < 0 ? '#b91c1c' : '';
      S += s; C += c;
    });
    document.getElementById('tS').textContent = f(S); document.getElementById('tC').textContent = f(C);
    var t = document.getElementById('tP'); t.textContent = f(S - C); t.style.color = S - C < 0 ? '#b91c1c' : '#047857';
  }
  tb.addEventListener('input', calc);
  document.getElementById('chAdd').addEventListener('click', function () {
    var src = Array.prototype.find.call(tb.rows, function (r) { return !r.classList.contains('billed'); }) || tb.rows[0];
    var tr = src.cloneNode(true); tr.classList.remove('billed');
    tr.querySelectorAll('input, select').forEach(function (e) {
      e.disabled = false; e.readOnly = false; e.name = e.name.replace(/ch\[\d+\]/, 'ch[' + n + ']');
      if (e.type === 'hidden' || e.classList.contains('sr') || e.classList.contains('cr') || (e.tagName === 'INPUT' && !e.classList.contains('q') && !e.classList.contains('x'))) e.value = '';
      if (e.classList.contains('q') || e.classList.contains('x')) e.value = 1;
      if (e.tagName === 'SELECT') e.selectedIndex = 0;
    });
    var pill = tr.querySelector('.wpill'); if (pill) pill.parentNode.remove();
    var last = tr.lastElementChild; if (!last.querySelector('[data-del]')) last.innerHTML = '<button type="button" class="mz-btn" data-del>×</button>';
    n++; tb.appendChild(tr); calc();
  });
  tb.addEventListener('click', function (e) {
    if (!e.target.closest('[data-del]')) return;
    var tr = e.target.closest('tr');
    if (tb.rows.length > 1) tr.remove(); else tr.querySelectorAll('input:not([type=hidden]), select').forEach(function (x) { x.value = x.classList.contains('q') || x.classList.contains('x') ? 1 : ''; });
    calc();
  });
  calc();
})();
</script>
@endsection
