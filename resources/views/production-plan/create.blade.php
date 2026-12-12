@extends('layouts.layout')
@section('content')
{{-- (2026-12-12) Plan sales orders into production orders. Lines are grouped by product: lines of the same product
     for the same location become ONE production order when "Club the same items" is on (one run, one set-up).
     Priority per line; the sales order's delivery date is the needed-by date in the planner.
     Posts to production-plan/generate (MobizErpController::production_productionPlanGenerate). --}}
@include('partials.mz-style')
@php
  $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
  $groups = $items->groupBy('item_id')->sortBy(fn ($g) => strtolower($g->first()->productt->name ?? ''));
  $delivery = function ($so) {
      $d = $so->scheduled_date ?? $so->schedule_date ?? null;
      return $d ? \Carbon\Carbon::parse($d)->toDateString() : null;
  };
  $today = now()->toDateString();
@endphp
<style>
  .pc { --ink:#1e1b4b; --acc:#4f46e5; --line:#e8e8ef; --soft:#f6f6fb; --muted:#6b6a85; }
  .pc-hero { position:relative; overflow:hidden; border-radius:16px; padding:18px 20px; margin-bottom:10px; color:#fff; background:linear-gradient(135deg, #1e1b4b, #272366); }
  .pc-hero h1 { margin:0; font-size:1.25rem; font-weight:700; color:#fff !important; }
  .pc-hero p { margin:3px 0 0; font-size:.83rem; color:#c9c6f5 !important; }
  .pc-hero .acts { position:absolute; right:18px; top:18px; display:flex; gap:8px; }
  .pc-hb { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 13px; border-radius:10px; font-size:.8rem; font-weight:600; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.26); color:#fff !important; text-decoration:none !important; }
  .pc-card { background:#fff; border:1px solid var(--line); border-radius:14px; }
  .pc-bar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line); }
  .pc-bar label { margin:0; font-size:.78rem; font-weight:700; color:var(--ink); display:inline-flex; align-items:center; gap:6px; }
  .pc-bar select, .pc-bar input[type=search] { height:34px; border:1px solid var(--line); border-radius:9px; padding:0 10px; font-size:.82rem; }
  .pc-btn { height:34px; border-radius:9px; border:1px solid var(--line); background:#fff; color:var(--ink); font-weight:700; font-size:.8rem; padding:0 12px; }
  .pc-btn.pri { background:var(--ink); border-color:var(--ink); color:#fff; }
  .pc-t { width:100%; border-collapse:collapse; font-size:.82rem; }
  .pc-t th { background:#f8f9fc; color:var(--muted); font-size:.64rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; padding:8px 10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .pc-t td { padding:7px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .pc-t .n { text-align:right; white-space:nowrap; }
  .pc-t small { color:var(--muted); }
  .pc-g td { background:#fbfbfe; font-weight:800; color:var(--ink); border-bottom:1px solid var(--line); }
  .pc-g td small { font-weight:600; }
  .pc-g .club { display:inline-flex; align-items:center; gap:4px; font-size:.7rem; font-weight:800; color:#0e7c6b; background:#e3f6f2; padding:2px 8px; border-radius:999px; margin-left:8px; }
  .pc-t input[type=number], .pc-t select { height:32px; border:1px solid var(--line); border-radius:8px; padding:0 8px; font-size:.82rem; width:100%; }
  .pc-t input[type=number] { width:110px; text-align:right; }
  .pc-t input.bad { border-color:#dc2626; background:#fef2f2; }
  .pc-due.late { color:#b91c1c; font-weight:800; }
  .pc-foot { position:sticky; bottom:0; background:#fff; border-top:1px solid var(--line); padding:10px 14px; display:flex; gap:10px; align-items:center; flex-wrap:wrap; border-radius:0 0 14px 14px; }
  .pc-foot .sum { font-size:.82rem; color:var(--muted); } .pc-foot .sum b { color:var(--ink); }
  .pc-empty { padding:40px; text-align:center; color:var(--muted); }
  .pc-x { width:16px; height:16px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pc">
      <div class="pc-hero">
        <h1>Plan sales orders</h1>
        <p>Sales order lines still to be produced. Enter what to make; lines of the same item can run as one production order.</p>
        <div class="acts"><a class="pc-hb" href="{{ route('production-plan.index') }}"><i class="mdi mdi-chart-gantt"></i> Planner</a></div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form id="productionOrderForm" action="{{ route('production-plan.generate') }}" method="POST" class="pc-card">
        @csrf
        <div class="pc-bar">
          <input type="search" id="pcFind" placeholder="Find item, sales order or customer" style="min-width:240px">
          <label>Location for ticked
            <select id="pcLocAll"><option value="">—</option>@foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
          </label>
          <button class="pc-btn" type="button" id="pcFillAll"><i class="mdi mdi-arrow-collapse-down"></i> Plan everything still needed</button>
          <button class="pc-btn" type="button" id="pcClear">Clear</button>
          <span style="flex:1"></span>
          <label title="Lines of the same item for the same location become one production order"><input type="checkbox" name="club" value="1" id="pcClub" class="pc-x" checked> Club the same items into one order</label>
          <input type="hidden" name="club" value="0" disabled id="pcClubOff">
        </div>

        @if($items->isEmpty())
          <div class="pc-empty"><i class="mdi mdi-check-circle-outline" style="font-size:28px;color:#0e7c6b"></i><br>Every sales order line is planned.</div>
        @else
        <div style="overflow:auto">
          <table class="pc-t" id="pcTable">
            <thead><tr><th><input type="checkbox" class="pc-x" id="pcAll" aria-label="Tick all"></th><th>Sales order</th><th>Customer</th><th>Delivery</th><th class="n">Ordered</th><th class="n">Planned</th><th class="n">Still needed</th><th>Location</th><th>Priority</th><th class="n">Make now</th><th></th></tr></thead>
            <tbody>
            @foreach($groups as $pid => $g)
              @php $p = $g->first(); @endphp
              <tr class="pc-g" data-pid="{{ $pid }}"><td colspan="11">{{ $p->productt->name ?? 'N/A' }} <small>· {{ $g->count() }} line{{ $g->count() > 1 ? 's' : '' }} · {{ $n($g->sum(fn ($i) => $i->required_qty)) }} {{ $p->unitData->name ?? '' }} still needed</small>
                @if($g->count() > 1)<span class="club" data-club><i class="mdi mdi-link-variant"></i> can run as one order</span>@endif</td></tr>
              @foreach($g->sortBy(fn ($i) => $delivery($i->goodsOutOrderr ?? (object) []) ?? '9999') as $item)
                @php $so = $item->goodsOutOrderr; $dd = $so ? $delivery($so) : null; @endphp
                <tr class="pc-r" data-pid="{{ $pid }}" data-find="{{ strtolower(($item->productt->name ?? '') . ' ' . ($so->invoice_no ?? '') . ' ' . ($so->customerr->name ?? '')) }}">
                  <td><input type="checkbox" class="pc-x pc-tick" aria-label="Tick"></td>
                  <td><b>{{ $so->invoice_no ?? 'N/A' }}</b><br><small>{{ $so && $so->in_date ? \Carbon\Carbon::parse($so->in_date)->format('d M') : '' }}</small></td>
                  <td>{{ $so->customerr->name ?? '–' }}</td>
                  <td class="pc-due {{ $dd && $dd < $today ? 'late' : '' }}">{{ $dd ? \Carbon\Carbon::parse($dd)->format('d M') : '–' }}</td>
                  <td class="n">{{ $n($item->invoiced_quantity) }} <small>{{ $item->unitData->name ?? '' }}</small></td>
                  <td class="n">{{ $n($item->planned_qty) }}</td>
                  <td class="n"><b>{{ $n($item->required_qty) }}</b></td>
                  <td>
                    <select name="items[{{ $item->id }}][location]" class="pc-loc">
                      <option value="">Location</option>
                      @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old("items.$item->id.location") == $warehouse->id || ($warehouses->count() === 1 && !old("items.$item->id.location")))>{{ $warehouse->name }}</option>@endforeach
                    </select>
                  </td>
                  <td><select name="items[{{ $item->id }}][priority]" class="pc-pri"><option value="0">Normal</option><option value="1" @selected(old("items.$item->id.priority") == 1)>High</option><option value="2" @selected(old("items.$item->id.priority") == 2)>Urgent</option></select></td>
                  <td class="n">
                    <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                    <input type="number" name="items[{{ $item->id }}][planned_qty]" class="pc-qty" data-max="{{ $item->required_qty }}" min="0" max="{{ $item->required_qty }}" step="any"
                           value="{{ old("items.$item->id.planned_qty", '') }}" placeholder="0">
                  </td>
                  <td><button type="button" class="pc-btn view-details" data-id="{{ $item->id }}" title="Planning history"><i class="mdi mdi-history"></i></button></td>
                </tr>
              @endforeach
            @endforeach
            </tbody>
          </table>
        </div>
        <div class="pc-foot">
          <span class="sum" id="pcSum">Enter a quantity on the lines to make.</span>
          <span style="flex:1"></span>
          <button type="submit" class="pc-btn pri" id="pcGo"><i class="mdi mdi-cogs"></i> Create production orders</button>
        </div>
        @endif
      </form>
    </div>
  </div>
</div>

<!-- planning history of one line -->
<div class="modal fade" id="detailsModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Sales order line and planning history</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
    <div class="modal-body">
      <div class="row">
        <div class="col-md-6">
          <table class="table table-sm">
            <tr><th>Sales order</th><td id="so-number"></td></tr><tr><th>Customer</th><td id="customer-name"></td></tr><tr><th>Product</th><td id="product-name"></td></tr>
            <tr><th>Ordered</th><td id="invoiced-quantity"></td></tr><tr><th>Planned so far</th><td id="planned-quantity"></td></tr><tr><th>Still needed</th><td id="required-quantity"></td></tr>
          </table>
        </div>
        <div class="col-md-6">
          <table class="table table-sm" id="history-table"><thead><tr><th>Date</th><th>Qty</th><th>Location</th><th>By</th></tr></thead><tbody></tbody></table>
          <div id="no-history" class="text-center text-muted">Not planned yet.</div>
        </div>
      </div>
    </div>
  </div></div>
</div>
@endsection

@section('script')
<script>
$(function () {
  const esc = s => $('<div>').text(s == null ? '' : String(s)).html();
  const rows = () => $('#pcTable .pc-r:visible');
  function sum() {
    let lines = 0, orders = new Set(), bad = 0;
    const club = $('#pcClub').is(':checked');
    $('#pcTable .pc-r').each(function () {
      const q = parseFloat($(this).find('.pc-qty').val()) || 0, max = parseFloat($(this).find('.pc-qty').data('max')) || 0;
      $(this).find('.pc-qty').toggleClass('bad', q > max + 0.0005);
      if (q > max + 0.0005) bad++;
      if (q > 0) { lines++; orders.add(club ? $(this).data('pid') + '|' + $(this).find('.pc-loc').val() : lines); }
    });
    $('#pcSum').html(lines ? `<b>${lines}</b> line${lines > 1 ? 's' : ''} → <b>${orders.size}</b> production order${orders.size > 1 ? 's' : ''}${club && orders.size < lines ? ' (same items clubbed)' : ''}${bad ? ' · <span style="color:#b91c1c">' + bad + ' more than still needed</span>' : ''}` : 'Enter a quantity on the lines to make.');
    $('#pcGo').prop('disabled', !lines || bad > 0);
    $('[data-club]').toggle(club);
  }
  $('#pcTable').on('input change', '.pc-qty, .pc-loc', sum);
  $('#pcClub').on('change', function () { $('#pcClubOff').prop('disabled', this.checked); sum(); });
  $('#pcAll').on('change', function () { rows().find('.pc-tick').prop('checked', this.checked); });
  $('#pcFillAll').on('click', function () {
    const ticked = $('#pcTable .pc-tick:checked').closest('.pc-r');
    (ticked.length ? ticked : rows()).each(function () { const i = $(this).find('.pc-qty'); i.val(i.data('max')); });
    sum();
  });
  $('#pcClear').on('click', function () { $('#pcTable .pc-qty').val(''); sum(); });
  $('#pcLocAll').on('change', function () {
    const v = this.value; if (!v) return;
    const ticked = $('#pcTable .pc-tick:checked').closest('.pc-r');
    (ticked.length ? ticked : rows()).find('.pc-loc').val(v);
    sum();
  });
  $('#pcFind').on('input', function () {
    const t = this.value.trim().toLowerCase();
    $('#pcTable .pc-r').each(function () { $(this).toggle(!t || String($(this).data('find')).includes(t)); });
    $('#pcTable .pc-g').each(function () { const pid = $(this).data('pid'); $(this).toggle($(`#pcTable .pc-r[data-pid="${pid}"]:visible`).length > 0); });
  });
  $('#productionOrderForm').on('submit', function (e) {
    let miss = null;
    $('#pcTable .pc-r').each(function () {
      const q = parseFloat($(this).find('.pc-qty').val()) || 0;
      if (q > 0 && !$(this).find('.pc-loc').val()) { miss = $(this); return false; }
    });
    if (miss) { e.preventDefault(); miss.find('.pc-loc').focus(); alert('Choose the production location for every line you plan.'); return; }
    $('#pcGo').prop('disabled', true).text('Creating…');
  });
  sum();

  $('.view-details').on('click', function () {
    const itemId = $(this).data('id');
    $('#detailsModal').modal('show');
    $('#history-table tbody').empty(); $('#no-history').show();
    $.get(@json(url('production-plan/details')) + '/' + itemId, function (r) {
      if (!r.success) return;
      $('#so-number').text(r.data.sales_order); $('#customer-name').text(r.data.customer); $('#product-name').text(r.data.product);
      $('#invoiced-quantity').text(r.data.invoiced_quantity); $('#planned-quantity').text(r.data.planned_qty); $('#required-quantity').text(r.data.required_qty);
      if (r.data.history && r.data.history.length) {
        $('#no-history').hide();
        r.data.history.forEach(h => $('#history-table tbody').append(`<tr><td>${esc(h.date)}</td><td>${esc(h.planned_qty)}</td><td>${esc(h.location)}</td><td>${esc(h.added_by)}</td></tr>`));
      }
    }).fail(() => alert('Could not load the details. Please try again.'));
  });
});
</script>
@endsection
