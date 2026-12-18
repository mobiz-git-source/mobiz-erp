@extends('layouts.layout')
@section('content')
{{-- (2026-12-12) Plan sales orders into production orders. Lines are grouped by product: lines of the same product
     for the same location become ONE production order when "Club the same items" is on (one run, one set-up).
     Priority per line; the sales order's delivery date is the needed-by date in the planner.
     Posts to production-plan/generate (MobizErpController::production_productionPlanGenerate). --}}
@include('partials.mz-style')
@php
  $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
  $delivery = function ($so) {
      $d = $so->scheduled_date ?? $so->schedule_date ?? null;
      return $d ? \Carbon\Carbon::parse($d)->toDateString() : null;
  };
  $today = now()->toDateString();
  // (2026-12-18) one block per sales order (its priority, needed-by and start day are set for the order), earliest delivery first
  $orders = $items->groupBy('goods_out_id')->sortBy(fn ($g) => ($g->first()->goodsOutOrderr ? ($delivery($g->first()->goodsOutOrderr) ?? '9999') : '9999') . sprintf('%012d', $g->first()->goods_out_id));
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
  .pc-o td { background:#f5f5fc; border-top:2px solid #e2e1f3; border-bottom:1px solid var(--line); vertical-align:middle; }
  .pc-o .so { font-weight:800; color:var(--ink); font-size:.9rem; }
  .pc-o .meta { color:var(--muted); font-size:.76rem; }
  .pc-o .ctl { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; justify-content:flex-end; }
  .pc-o .ctl label { display:flex; flex-direction:column; gap:2px; margin:0; font-size:.66rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.03em; }
  .pc-o .ctl select, .pc-o .ctl input { height:34px; border:1px solid var(--line); border-radius:9px; padding:0 10px; font-size:.82rem; font-weight:600; color:var(--ink); background-color:#fff; box-shadow:none; outline:0; }
  /* the date boxes are the site's date picker (a text box in the company format, mz-dates) */
  .pc-o .ctl input { width:138px; } .pc-o .ctl input.mz-date-alt { padding-right:30px !important; background-position:right 9px center; }
  .pc-o .ctl select:focus, .pc-o .ctl input:focus { border-color:#a5a0ff; box-shadow:0 0 0 3px rgba(124,108,255,.15); }
  .pc-oplan.done { background:#ecfdf5; border-color:#a7e3c8; color:#0e7c6b; }
  .pc-r.flash td { animation:pcFlash 1.2s ease-out; } @keyframes pcFlash { 0% { background:#eef0ff; } 100% { background:transparent; } }
  .pc-o .ctl input.need { border-color:#dc2626 !important; background-color:#fef2f2 !important; }
  .pc-onote { flex-basis:100%; text-align:right; font-size:.72rem; font-weight:700; color:var(--muted); min-height:0; }
  .pc-o .ctl select.p1 { border-color:#e0891b; color:#b45309; font-weight:700; } .pc-o .ctl select.p2 { border-color:#ef4444; color:#b91c1c; font-weight:700; }
  .pc-ostat { display:inline-flex; align-items:center; gap:4px; font-size:.72rem; font-weight:800; padding:2px 9px; border-radius:999px; margin-left:8px; }
  .pc-ostat.ok { color:#0e7c6b; background:#e3f6f2; } .pc-ostat.short { color:#b91c1c; background:#fee2e2; } .pc-ostat.semi { color:#b45309; background:#fef3c7; }
  .pc-mat { font-size:.74rem; line-height:1.35; min-width:220px; }
  .pc-mat .ok { color:#0e7c6b; font-weight:700; } .pc-mat .short { color:#b91c1c; font-weight:700; } .pc-mat .semi { color:#b45309; font-weight:700; } .pc-mat .mute { color:var(--muted); }
  .pc-mat ul { margin:2px 0 0; padding-left:15px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pc">
      <div class="pc-hero">
        <h1>Plan sales orders</h1>
        <p>Sales orders still to be produced, order by order: set each order's priority, needed-by and start day, and see whether the materials are there before you plan it.</p>
        <div class="acts"><a class="pc-hb" href="{{ route('production-plan.index') }}"><i class="mdi mdi-chart-gantt"></i> Planner</a></div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form id="productionOrderForm" action="{{ route('production-plan.generate') }}" method="POST" class="pc-card">
        @csrf
        <div class="pc-bar">
          <input type="search" id="pcFind" placeholder="Find sales order, customer or item" style="min-width:240px">
          <label>Location for ticked
            <select id="pcLocAll"><option value="">—</option>@foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
          </label>
          <button class="pc-btn" type="button" id="pcFillAll"><i class="mdi mdi-arrow-collapse-down"></i> Plan everything still needed</button>
          <button class="pc-btn" type="button" id="pcClear">Clear</button>
          <span style="flex:1"></span>
          <label title="Lines of the same item for the same location and start day become one production order"><input type="checkbox" name="club" value="1" id="pcClub" class="pc-x" checked> Club the same items into one order</label>
          <input type="hidden" name="club" value="0" disabled id="pcClubOff">
        </div>

        @if($items->isEmpty())
          <div class="pc-empty"><i class="mdi mdi-check-circle-outline" style="font-size:28px;color:#0e7c6b"></i><br>Every sales order line is planned.</div>
        @else
        <div style="overflow:auto">
          <table class="pc-t" id="pcTable">
            <thead><tr><th><input type="checkbox" class="pc-x" id="pcAll" aria-label="Tick all"></th><th>Item</th><th class="n">Ordered</th><th class="n">Planned</th><th class="n">Still needed</th><th>Location</th><th class="n">Make now</th><th>Materials</th><th></th></tr></thead>
            <tbody>
            @foreach($orders as $soId => $g)
              @php $so = $g->first()->goodsOutOrderr; $dd = $so ? $delivery($so) : null; @endphp
              <tr class="pc-o" data-so="{{ $soId }}" data-find="{{ strtolower(($so->invoice_no ?? '') . ' ' . ($so->customerr->name ?? '') . ' ' . $g->map(fn ($i) => $i->productt->name ?? '')->implode(' ')) }}">
                <td><input type="checkbox" class="pc-x pc-otick" aria-label="Tick the order"></td>
                <td colspan="4">
                  <span class="so">{{ $so->invoice_no ?? 'N/A' }}</span> · <b>{{ $so->customerr->name ?? '–' }}</b>
                  <span class="pc-ostat" data-ostat style="display:none"></span><br>
                  <span class="meta">Ordered {{ $so && $so->in_date ? \Carbon\Carbon::parse($so->in_date)->format('d M') : '–' }}
                    · delivery <span class="pc-due {{ $dd && $dd < $today ? 'late' : '' }}">{{ $dd ? \Carbon\Carbon::parse($dd)->format('d M Y') : 'not set' }}</span>
                    · {{ $g->count() }} item{{ $g->count() > 1 ? 's' : '' }}</span>
                </td>
                <td colspan="4">
                  <div class="ctl">
                    <label>Priority
                      <select name="orders[{{ $soId }}][priority]" class="pc-opri">
                        <option value="0">Normal</option><option value="1" @selected(old("orders.$soId.priority") == 1)>High</option><option value="2" @selected(old("orders.$soId.priority") == 2)>Urgent</option>
                      </select></label>
                    <label title="The planner aims to finish by this day">Needed by
                      <input type="date" name="orders[{{ $soId }}][due]" class="pc-odue" value="{{ old("orders.$soId.due", $dd) }}"></label>
                    <label title="The day production of this order starts: it is kept on that day in the planner, and later moves are measured against it">Start on *
                      <input type="date" name="orders[{{ $soId }}][start]" class="pc-ostart" min="{{ $today }}" value="{{ old("orders.$soId.start") }}"></label>
                    <button type="button" class="pc-btn pc-oplan" title="Make everything this order still needs"><i class="mdi mdi-arrow-collapse-down"></i> Plan order</button>
                  </div>
                </td>
              </tr>
              @foreach($g as $item)
                <tr class="pc-r" data-so="{{ $soId }}" data-pid="{{ $item->item_id }}" data-line="{{ $item->id }}">
                  <td><input type="checkbox" class="pc-x pc-tick" aria-label="Tick"></td>
                  <td><b>{{ $item->productt->name ?? 'N/A' }}</b></td>
                  <td class="n">{{ $n($item->invoiced_quantity) }} <small>{{ $item->unitData->name ?? '' }}</small></td>
                  <td class="n">{{ $n($item->planned_qty) }}</td>
                  <td class="n"><b>{{ $n($item->required_qty) }}</b></td>
                  <td>
                    <select name="items[{{ $item->id }}][location]" class="pc-loc">
                      <option value="">Location</option>
                      @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old("items.$item->id.location") == $warehouse->id || ($warehouses->count() === 1 && !old("items.$item->id.location")))>{{ $warehouse->name }}</option>@endforeach
                    </select>
                  </td>
                  <td class="n">
                    <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                    <input type="number" name="items[{{ $item->id }}][planned_qty]" class="pc-qty" data-max="{{ $item->required_qty }}" min="0" max="{{ $item->required_qty }}" step="any"
                           value="{{ old("items.$item->id.planned_qty", '') }}" placeholder="0">
                  </td>
                  <td class="pc-mat"><span class="mute">Enter a quantity</span></td>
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
  const MAT = Object.assign({ need: {}, items: {}, free: {}, elsewhere: {} }, {!! $materialsJson !!} || {});
  const n3 = v => Math.round((parseFloat(v) || 0) * 1000) / 1000;
  const fmtQ = v => (Math.round(v * 1000) / 1000).toLocaleString('en', { maximumFractionDigits: 3 });
  const rows = () => $('#pcTable .pc-r').filter(function () { return $(this).css('display') !== 'none'; });
  const orderOf = r => $(`#pcTable .pc-o[data-so="${$(r).data('so')}"]`);

  // (2026-12-18) materials, line by line in planning order: priority, then start day, then needed-by
  function materials() {
    try { materialsRun(); } catch (e) {   // the rest of the page keeps working
      console.error('Materials check failed', e);
      $('#pcTable .pc-mat').html('<span class="mute">Materials could not be checked</span>');
    }
  }
  function materialsRun() {
    const pool = {};
    Object.keys(MAT.free || {}).forEach(i => { pool[i] = Object.assign({}, MAT.free[i]); });
    const lines = $('#pcTable .pc-r').toArray().map((r, idx) => {
      const $o = orderOf(r);
      return { r, idx, pri: +($o.find('.pc-opri').val() || 0), start: $o.find('.pc-ostart').val() || '9999', due: $o.find('.pc-odue').val() || '9999',
               qty: n3($(r).find('.pc-qty').val()), still: n3($(r).find('.pc-qty').data('max')), loc: $(r).find('.pc-loc').val() };
    });
    const planned = lines.filter(l => l.qty > 0).sort((a, b) => b.pri - a.pri || a.start.localeCompare(b.start) || a.due.localeCompare(b.due) || a.idx - b.idx);
    const rest = lines.filter(l => !(l.qty > 0));
    const status = {};
    const check = (l, take) => {
      const $c = $(l.r).find('.pc-mat');
      if (!l.loc) { $c.html('<span class="mute">Choose the location</span>'); return null; }
      const need = (MAT.need[$(l.r).data('line')] || {})[l.loc];
      if (need === 'nobom' || need === undefined) { $c.html('<span class="short">No BOM for this item</span>'); return 'short'; }
      if (need === 'unit') { $c.html('<span class="short">Unit of the order cannot be converted to the BOM unit</span>'); return 'short'; }
      const q = take ? l.qty : l.still;
      const short = [];
      need.forEach(([item, per]) => {
        const req = per * q, p = pool[item] || (pool[item] = {});
        const avail = p[l.loc] || 0;
        if (avail + 0.0005 < req) short.push({ item, miss: req - Math.max(avail, 0) });
        if (take) p[l.loc] = avail - req;
      });
      const head = take ? '' : '<span class="mute">For all still needed: </span>';
      if (!short.length) { $c.html(head + '<span class="ok"><i class="mdi mdi-check-circle-outline"></i> Materials there</span>'); return 'ok'; }
      const semiOnly = short.every(s => (MAT.items[s.item] || {}).semi);
      $c.html(head + `<span class="${semiOnly ? 'semi' : 'short'}">${semiOnly ? 'Semi-finished to make first' : 'Short'}</span><ul>` + short.map(s => {
        const it = MAT.items[s.item] || { name: '#' + s.item, unit: '', orders: [] }, else_ = (MAT.elsewhere || {})[s.item];
        const ords = (it.orders || []).filter(o => String(o.loc) === String(l.loc));
        return `<li>${esc(it.name)}${it.semi ? ' <small>(semi-finished)</small>' : ''}: <b>${fmtQ(s.miss)}</b> ${esc(it.unit)}`
          + (else_ ? ` <small>· ${fmtQ(else_)} in other locations</small>` : '')
          + (it.semi ? (ords.length ? ` <small>· in production: ${ords.map(o => esc(o.no) + ' (' + fmtQ(o.left) + ')').join(', ')}</small>` : ' <small>· no production order yet</small>') : '')
          + '</li>';
      }).join('') + '</ul>');
      return semiOnly ? 'semi' : 'short';
    };
    planned.forEach(l => { const st = check(l, true); const so = $(l.r).data('so'); if (st) (status[so] = status[so] || []).push(st); });
    rest.forEach(l => check(l, false));
    $('#pcTable .pc-o').each(function () {
      const list = status[$(this).data('so')] || [], $s = $(this).find('[data-ostat]');
      if (!list.length) { $s.hide(); return; }
      const k = list.includes('short') ? 'short' : (list.includes('semi') ? 'semi' : 'ok');
      $s.attr('class', 'pc-ostat ' + k).html(k === 'ok' ? '<i class="mdi mdi-check-circle-outline"></i> Materials ready' : (k === 'semi' ? '<i class="mdi mdi-progress-wrench"></i> Semi-finished to make first' : '<i class="mdi mdi-alert-outline"></i> Materials short')).show();
    });
  }

  function sum() {
    let lines = 0, orders = new Set(), bad = 0;
    const club = $('#pcClub').is(':checked');
    $('#pcTable .pc-r').each(function () {
      const q = parseFloat($(this).find('.pc-qty').val()) || 0, max = parseFloat($(this).find('.pc-qty').data('max')) || 0;
      $(this).find('.pc-qty').toggleClass('bad', q > max + 0.0005);
      if (q > max + 0.0005) bad++;
      if (q > 0) { lines++; orders.add(club ? $(this).data('pid') + '|' + $(this).find('.pc-loc').val() + '|' + (orderOf(this).find('.pc-ostart').val() || '-') : lines); }
    });
    $('#pcSum').html(lines ? `<b>${lines}</b> line${lines > 1 ? 's' : ''} → <b>${orders.size}</b> production order${orders.size > 1 ? 's' : ''}${club && orders.size < lines ? ' (same items clubbed)' : ''}${bad ? ' · <span style="color:#b91c1c">' + bad + ' more than still needed</span>' : ''}` : 'Enter a quantity on the lines to make, or Plan order.');
    $('#pcGo').prop('disabled', !lines || bad > 0);
    materials();
  }
  $('#pcTable').on('input change', '.pc-qty, .pc-loc, .pc-ostart, .pc-odue', sum);
  $('#pcTable').on('change', '.pc-ostart', function () { if (this.value) $(this).closest('.ctl').find('.pc-ostart').removeClass('need'); });
  $('#pcTable').on('change', '.pc-opri', function () { $(this).toggleClass('p1', this.value === '1').toggleClass('p2', this.value === '2'); sum(); });
  // Plan order: every line of the order gets what it still needs (and the location, when there is only one)
  $('#pcTable').on('click', '.pc-oplan', function () {
    const $o = $(this).closest('.pc-o'), $btn = $(this);
    let filled = 0, noLoc = 0;
    $(`#pcTable .pc-r[data-so="${$o.data('so')}"]`).each(function () {
      const i = $(this).find('.pc-qty'), max = n3(i.data('max'));
      if (max <= 0) return;
      i.val(max); filled++;
      const $l = $(this).find('.pc-loc');
      if (!$l.val() && $l.find('option[value!=""]').length === 1) $l.val($l.find('option[value!=""]').val());
      if (!$l.val()) noLoc++;
      $(this).removeClass('flash'); void this.offsetWidth; $(this).addClass('flash');
    });
    sum();
    let $note = $o.find('.pc-onote');
    if (!$note.length) $note = $('<div class="pc-onote"></div>').appendTo($o.find('.ctl'));
    const noStart = filled && !$o.find('.pc-ostart').first().val();
    if (noStart) $o.find('.pc-ostart').addClass('need');
    $note.text(filled ? `${filled} line${filled > 1 ? 's' : ''} set to what is still needed` + (noLoc ? ` · choose the location for ${noLoc}` : '') + (noStart ? ' · choose the start day' : '') : 'Nothing left to plan on this order.');
    if (filled) $btn.addClass('done').html('<i class="mdi mdi-check"></i> Planned');
    if (noLoc) $(`#pcTable .pc-r[data-so="${$o.data('so')}"] .pc-loc`).filter(function () { return !this.value; }).first().focus();
  });
  // a changed quantity un-marks the button
  $('#pcTable').on('input', '.pc-qty', function () {
    orderOf($(this).closest('.pc-r')).find('.pc-oplan.done').removeClass('done').html('<i class="mdi mdi-arrow-collapse-down"></i> Plan order');
  });
  $('#pcTable').on('change', '.pc-otick', function () { $(`#pcTable .pc-r[data-so="${$(this).closest('.pc-o').data('so')}"] .pc-tick`).prop('checked', this.checked); });
  $('#pcClub').on('change', function () { $('#pcClubOff').prop('disabled', this.checked); sum(); });
  $('#pcAll').on('change', function () { rows().find('.pc-tick').prop('checked', this.checked); $('#pcTable .pc-otick').prop('checked', this.checked); });
  $('#pcFillAll').on('click', function () {
    const ticked = $('#pcTable .pc-tick:checked').closest('.pc-r');
    (ticked.length ? ticked : rows()).each(function () { const i = $(this).find('.pc-qty'); i.val(i.data('max')); });
    sum();
  });
  $('#pcClear').on('click', function () {
    $('#pcTable .pc-qty').val(''); $('#pcTable .pc-onote').remove();
    $('#pcTable .pc-oplan.done').removeClass('done').html('<i class="mdi mdi-arrow-collapse-down"></i> Plan order');
    sum();
  });
  $('#pcLocAll').on('change', function () {
    const v = this.value; if (!v) return;
    const ticked = $('#pcTable .pc-tick:checked').closest('.pc-r');
    (ticked.length ? ticked : rows()).find('.pc-loc').val(v);
    sum();
  });
  $('#pcFind').on('input', function () {
    const t = this.value.trim().toLowerCase();
    $('#pcTable .pc-o').each(function () {
      const show = !t || String($(this).data('find')).includes(t);
      $(this).toggle(show);
      $(`#pcTable .pc-r[data-so="${$(this).data('so')}"]`).toggle(show);
    });
  });
  $('#productionOrderForm').on('submit', function (e) {
    let miss = null;
    $('#pcTable .pc-r').each(function () {
      const q = parseFloat($(this).find('.pc-qty').val()) || 0;
      if (q > 0 && !$(this).find('.pc-loc').val()) { miss = $(this); return false; }
    });
    if (miss) { e.preventDefault(); miss.find('.pc-loc').focus(); alert('Choose the production location for every line you plan.'); return; }
    // (2026-12-18) every order planned needs its start day
    const noStart = [];
    $('#pcTable .pc-o').each(function () {
      const so = $(this).data('so');
      const planned = $(`#pcTable .pc-r[data-so="${so}"]`).toArray().some(r => (parseFloat($(r).find('.pc-qty').val()) || 0) > 0);
      const $st = $(this).find('.pc-ostart');
      $st.toggleClass('need', planned && !$st.first().val());
      if (planned && !$st.first().val()) noStart.push($(this));
    });
    if (noStart.length) {
      e.preventDefault();
      const $f = noStart[0].find('.pc-ostart').filter(':visible').first();
      $f.length ? $f.focus() : noStart[0][0].scrollIntoView({ block: 'center' });
      alert('Choose the start day (Start on) for ' + noStart.map(x => x.find('.so').text()).join(', ') + '.');
      return;
    }
    $('#pcGo').prop('disabled', true).text('Creating…');
  });
  $('#pcTable .pc-opri').each(function () { $(this).toggleClass('p1', this.value === '1').toggleClass('p2', this.value === '2'); });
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
