@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) new direct delivery (MobizErpController@dd_create / dd_store) --}}
@include('partials.mz-style')
<style>
  .dd-form { padding:16px; }
  .dd-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; }
  @media (max-width: 1000px) { .dd-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .dd-form label { display:block; font-size:.66rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
  .dd-form select, .dd-form input[type=text], .dd-form input[type=date] { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .dd-form .wide { grid-column:span 2; }
  .dd-tbl { width:100%; border-collapse:collapse; font-size:.82rem; margin-top:16px; }
  .dd-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .dd-tbl td { padding:7px 10px; border-bottom:1px solid #f1f3f8; }
  .dd-tbl .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .dd-tbl input.q { width:110px; height:32px; border:1px solid var(--line); border-radius:7px; padding:0 8px; text-align:right; }
  .dd-tbl tr.na td { color:#9ca3af; }
  .dd-tbl input.ds { display:block; width:100%; min-width:220px; margin-top:4px; height:30px; border:1px solid var(--line); border-radius:7px; padding:0 8px; font-size:.78rem; }
  .dd-hint { margin-top:12px; padding:10px 12px; border-radius:10px; background:#f5f6ff; border:1px solid #e0e7ff; color:#3730a3; font-size:.8rem; line-height:1.5; }
  .dd-foot { display:flex; gap:10px; justify-content:flex-end; padding:12px 16px; border-top:1px solid var(--line); }
  .dd-foot .sv { height:38px; padding:0 22px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .dd-foot .sv[disabled] { opacity:.5; cursor:not-allowed; }
  .dd-foot .cn { height:38px; padding:0 18px; border:1px solid var(--line); border-radius:9px; background:#fff; color:#374151; font-weight:700; font-size:.85rem; display:inline-flex; align-items:center; text-decoration:none; }
</style>
@php $canSave = $ready && $so && $po && collect($lines)->whereNotNull('po_detail_id')->isNotEmpty(); @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>New direct delivery</h1><p>The supplier delivered to the customer's site: receive the goods and make the delivery note in one step</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('direct-delivery.index') }}"><i class="mdi mdi-arrow-left"></i> Direct deliveries</a></div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif
      @if(!$ready)<div class="mz-alert err">Direct delivery is not set up yet: run direct_delivery.sql on the database.</div>@endif

      <div class="mz-card">
        {{-- choosing the orders reloads the page with them --}}
        <form method="GET" action="{{ route('direct-delivery.create') }}" class="dd-form" id="ddPick">
          <div class="dd-grid">
            <div class="wide"><label for="so_id">Customer's sales order</label>
              <select id="so_id" name="so_id" onchange="document.getElementById('po_id').value='';this.form.submit()">
                <option value="">Choose the sales order…</option>
                @foreach($orders as $o)
                  <option value="{{ $o->id }}" {{ $so && $so->id === $o->id ? 'selected' : '' }}>{{ $o->invoice_no }} · {{ html_entity_decode((string) optional($o->customer->first())->name, ENT_QUOTES) }} · {{ sys_date($o->in_date) }}</option>
                @endforeach
              </select></div>
            <div class="wide"><label for="po_id">Supplier's purchase order</label>
              <select id="po_id" name="po_id" onchange="this.form.submit()" {{ $so ? '' : 'disabled' }}>
                <option value="">{{ $so ? ($pos->isEmpty() ? 'No open purchase order has these items' : 'Choose the purchase order…') : 'Choose the sales order first' }}</option>
                @foreach($pos as $p)
                  <option value="{{ $p->id }}" {{ $po && $po->id === $p->id ? 'selected' : '' }}>{{ $p->invoice_no }} · {{ html_entity_decode((string) optional($p->customer)->name, ENT_QUOTES) }} · {{ sys_date($p->in_date) }}</option>
                @endforeach
              </select></div>
          </div>
          @if($orders->isEmpty())
            <div class="dd-hint">No sales order has anything left to deliver.</div>
          @endif
        </form>

        @if($so)
        <form method="POST" action="{{ route('direct-delivery.store') }}" id="ddForm">
          @csrf
          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
          <input type="hidden" name="so_id" value="{{ $so->id }}">
          <input type="hidden" name="po_id" value="{{ $po->id ?? '' }}">
          <div class="dd-form" style="padding-top:0">
            <div class="dd-grid">
              <div><label for="in_date">Delivery date</label><input type="date" id="in_date" name="in_date" value="{{ old('in_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required></div>
              <div><label for="ref_no">Supplier's delivery note no.</label><input type="text" id="ref_no" name="ref_no" value="{{ old('ref_no') }}" maxlength="100" placeholder="as on the signed copy"></div>
              <div class="wide"><label for="narration">Narration</label><input type="text" id="narration" name="narration" value="{{ old('narration') }}" maxlength="500" placeholder="e.g. delivered to site, received by …"></div>
            </div>

            <div class="table-responsive">
              <table class="dd-tbl">
                <thead><tr><th>Item</th><th>Unit</th><th class="n">Ordered</th><th class="n">Delivered, not invoiced</th><th class="n">Left to deliver</th><th>On the PO</th><th class="n">Delivered now</th></tr></thead>
                <tbody>
                  @forelse($lines as $l)
                    @php $onPo = $po && $l['po_detail_id']; @endphp
                    <tr class="{{ $onPo ? '' : 'na' }}">
                      <td>{{ $l['item'] }}
                        @if($onPo)
                          <input type="text" class="ds" name="description[{{ $l['so_detail_id'] }}]" value="{{ old('description.' . $l['so_detail_id'], $l['description']) }}" maxlength="500" placeholder="Description (printed on the delivery note)">
                        @endif
                      </td>
                      <td>{{ $l['unit'] }}</td>
                      <td class="n">{{ rtrim(rtrim(number_format($l['ordered'], 3), '0'), '.') }}</td>
                      <td class="n">{{ $l['open'] > 0 ? rtrim(rtrim(number_format($l['open'], 3), '0'), '.') : '–' }}</td>
                      <td class="n">{{ rtrim(rtrim(number_format($l['left'], 3), '0'), '.') }}</td>
                      <td>
                        @if(!$po) —
                        @elseif($onPo) {{ rtrim(rtrim(number_format($l['po_qty'], 3), '0'), '.') }} {{ $l['po_unit'] }} left to receive
                          @if($l['po_ordered'] != $l['po_qty'])<span style="color:var(--muted);font-size:.74rem">(of {{ rtrim(rtrim(number_format($l['po_ordered'], 3), '0'), '.') }})</span>@endif
                          · @ {{ number_format($l['po_rate'], 2) }}
                        @else not on this PO @endif
                      </td>
                      <td class="n">
                        @if($onPo)
                          @php $cap = $l['unit_id'] === $l['po_unit_id'] ? min($l['left'], $l['po_qty']) : $l['left']; @endphp
                          <input class="q" type="number" step="any" min="0" max="{{ $cap }}" name="qty[{{ $l['so_detail_id'] }}]" value="{{ old('qty.' . $l['so_detail_id'], $cap) }}">
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="7" style="color:var(--muted);text-align:center;padding:20px">Nothing is left to deliver on this sales order.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="dd-hint">
              On save: the goods are received against the PO into the <b>{{ $whName }}</b> warehouse (GRN), and a pick list and delivery note are made
              for the sales order. You then go to the invoice screen to confirm the invoice from the same warehouse. Lines left at 0 are not delivered now.
              Undo is possible from the list until the invoice is made.<br>
              <b>Part deliveries:</b> enter only what was delivered now. The same sales order and PO appear here again with what is left, whether or not
              this delivery is invoiced yet. Invoice each delivery note on its own, or several together from the pending invoice list.
            </div>
          </div>
          <div class="dd-foot">
            <a class="cn" href="{{ route('direct-delivery.index') }}">Cancel</a>
            <button type="submit" class="sv" {{ $canSave ? '' : 'disabled' }}>Save and go to invoice</button>
          </div>
        </form>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var f = document.getElementById('ddForm'); if (!f) return;
  f.addEventListener('submit', function (e) {
    var any = [].some.call(f.querySelectorAll('input.q'), function (i) { return parseFloat(i.value) > 0; });
    if (!any) { e.preventDefault(); alert('Enter the quantity delivered on at least one line.'); return; }
    var b = f.querySelector('.sv'); b.disabled = true; b.textContent = 'Saving…';
  });
})();
</script>
@endsection
