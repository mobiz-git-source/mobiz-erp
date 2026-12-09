@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('partials.aging-kit')
@php
  $dec = $currencyDecimals ?? 2;
  $agingType = $agingType ?? 'agewise'; $viewType = $viewType ?? 'summary';
  $detail = $viewType !== 'summary';
  $agB = $agingBuckets ?? aging_buckets();   // (2026-11-29) this company's age buckets (System setup aging_buckets)
  $cols = $agingType === 'monthwise' && !empty($monthBuckets)
      ? collect($monthBuckets)->mapWithKeys(fn ($b, $k) => [$k => $b['display']])->all() + ['older' => 'Older']
      : collect($agB)->map(fn ($b) => $b['label'])->all();
  $heat = $agingType === 'monthwise' ? [] : collect($agB)->map(fn ($b) => $b['heat'])->all();
  $count = collect($data ?? [])->filter(fn ($r) => abs((float) ($r['total']['balance'] ?? 0)) > 0.0000001)->count();
  $asOn = sys_date($as_on_date ?? request('as_on_date') ?: now()->toDateString());
  // credit columns only when at least one customer has a credit limit or credit days
  $allRows = collect($data ?? []);
  $hasCredit = $allRows->contains(fn ($r) => (float) ($r['credit_limit'] ?? 0) > 0 || (int) ($r['credit_days'] ?? 0) > 0);
  $crCols = ($hasCredit && !$detail) ? 2 : 0;
  $smCol = $detail ? 0 : 1;   // salesman column (summary view)
  $span = ($detail ? 4 : 2) + count($cols) + $crCols + $smCol + 2;   // + Due / Overdue (2026-12-09)
  $byProvince = !empty($isProvinceFilterApplied) && !empty($groupedByProvince);
  $nf = fn ($v) => abs((float) $v) < 0.0000001 ? '<td class="n z" data-t="">–</td>' : '<td class="n' . ((float) $v < 0 ? ' neg' : '') . '">' . number_format((float) $v, $dec) . '</td>';
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ag">
      <div class="mz-hero">
        <div><h1>Customer ageing</h1><p>Open receivables by {{ $agingType === 'monthwise' ? 'invoice month' : 'age in days' }} · as on {{ $asOn }}</p></div>
        <div class="mz-right ag-noprint">
          <button type="button" class="mz-hb" onclick="agExcel()"><i class="mdi mdi-file-excel"></i> Excel</button>
          <button type="button" class="mz-hb" onclick="agPdf()"><i class="mdi mdi-file-pdf-box"></i> PDF</button>
          @if(Route::has('aging-report.customer'))<button type="button" class="mz-hb" onclick="agShare()" title="Email or WhatsApp one customer's ageing"><i class="mdi mdi-share-variant"></i> Email / WhatsApp</button>@endif
        </div>
      </div>
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif

      <form method="GET" action="{{ url('aging-report') }}" id="agingFilterForm" class="mz-card ag-filters ag-noprint">
        <div class="ag-f"><label>Ageing</label>
          <div class="ag-seg">
            <label><input type="radio" name="agingType" value="agewise" {{ $agingType !== 'monthwise' ? 'checked' : '' }}><span>By age</span></label>
            <label><input type="radio" name="agingType" value="monthwise" {{ $agingType === 'monthwise' ? 'checked' : '' }}><span>By month</span></label>
          </div>
        </div>
        <div class="ag-f"><label>View</label>
          <div class="ag-seg">
            <label><input type="radio" name="viewType" value="summary" {{ !$detail ? 'checked' : '' }}><span>Summary</span></label>
            <label><input type="radio" name="viewType" value="detail" {{ $detail ? 'checked' : '' }}><span>Invoices</span></label>
          </div>
        </div>
        <div class="ag-f wide"><label for="search">Customer name or code</label><input type="text" name="search" id="search" class="ag-in" value="{{ $searchQuery }}" placeholder="Search…"></div>
        <div class="ag-f"><label for="user_id">Sales executive</label>
          <select name="user_id" id="user_id" class="ag-in ag-auto"><option value="all">All</option>
            @foreach($user as $use)<option value="{{ $use->id }}" {{ request('user_id') == $use->id ? 'selected' : '' }}>{{ $use->name }}</option>@endforeach
          </select></div>
        <div class="ag-f"><label for="group_id">Group</label>
          <select name="group_id" id="group_id" class="ag-in ag-auto"><option value="all">All</option>
            @foreach($customerGroup as $group)<option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>@endforeach
          </select></div>
        @if(!empty($isRouteApplicable))
          <div class="ag-f wide"><label for="province_ids">Province</label>
            <select name="province_ids[]" id="province_ids" class="ag-in" multiple style="width:100%">
              <option value="all" {{ (empty(request('province_ids')) || in_array('all', (array) request('province_ids'))) ? 'selected' : '' }}>All</option>
              @foreach($provinces as $province)<option value="{{ $province->id }}" {{ in_array($province->id, (array) request('province_ids')) ? 'selected' : '' }}>{{ $province->name }}</option>@endforeach
            </select></div>
          <div class="ag-f"><label for="route_id">Route</label>
            <select name="route_id" id="route_id" class="ag-in ag-auto"><option value="all">All routes</option>
              @foreach($routes as $route)<option value="{{ $route->id }}" {{ request('route_id') == $route->id ? 'selected' : '' }}>{{ $route->name }}</option>@endforeach
            </select></div>
        @endif
        @if(!$detail)
          <div class="ag-f"><label for="as_on_date">As on date</label><input type="date" name="as_on_date" id="as_on_date" class="ag-in ag-auto" value="{{ request('as_on_date') }}"></div>
        @else
          <div class="ag-f" style="min-width:110px"><label for="days_filter">Older than (days)</label><input type="number" name="days_filter" id="days_filter" class="ag-in" min="0" value="{{ request('days_filter') }}" placeholder="0"></div>
        @endif
        <div class="ag-actions"><button type="submit" class="mz-btn go"><i class="mdi mdi-magnify"></i> Show</button></div>
      </form>

      @include('partials.aging-kpis', ['totals' => $grandTotals, 'noun' => $count === 1 ? 'customer' : 'customers', 'dueCards' => true])

      <div class="mz-card" style="overflow:hidden">
        <div class="ag-bar ag-noprint"><input type="text" id="agQ" placeholder="Filter customers on this page…" autocomplete="off"><span class="cnt" id="agCnt"></span></div>
        <div class="mz-scroll" style="max-height:70vh">
          <table class="mz-tbl ag-tbl" id="value-table">
            <thead><tr>
              @if($detail)<th>Invoice</th><th>Date</th><th class="n">Days</th>@else<th>Customer</th><th>Salesman</th>@if($crCols)<th class="n">Credit limit</th><th class="n">Credit days</th>@endif @endif
              <th class="n" data-b="balance">Balance</th>
              <th class="n" data-b="due" title="Within the customer's credit days">Due</th><th class="n ag-od" data-b="overdue" title="Past the customer's credit days">Overdue</th>
              @foreach($cols as $k => $label)<th class="n {{ $heat[$k] ?? '' }}" data-b="{{ $k }}">{{ $label }}</th>@endforeach
            </tr></thead>
            <tbody>
              @if($byProvince)
                @foreach($groupedByProvince as $pi => $pg)
                  <tr data-kind="province">
                    @if($detail)
                      <td colspan="{{ $span }}" data-t="{{ $pg['province_name'] }}"><i class="mdi mdi-map-marker"></i> {{ $pg['province_name'] }}</td>
                    @else
                      <td data-t="{{ $pg['province_name'] }}"><i class="mdi mdi-map-marker"></i> {{ $pg['province_name'] }}</td>
                      <td data-t=""></td>
                      @if($crCols)<td data-t=""></td><td data-t=""></td>@endif
                      {!! $nf($pg['totals']['balance'] ?? 0) !!}{!! $nf($pg['totals']['due'] ?? 0) !!}{!! $nf($pg['totals']['overdue'] ?? 0) !!}
                      @foreach($cols as $k => $label){!! $nf($pg['totals'][$k] ?? 0) !!}@endforeach
                    @endif
                  </tr>
                  @include('partials.aging-rows', ['rows' => $pg['customers'], 'sub' => 'salesman', 'subCol' => true, 'pfx' => 'p' . $pi, 'credit' => $hasCredit, 'dueCols' => true, 'shareRoute' => Route::has('aging-report.customer') ? 'aging-report.customer' : null, 'shareAsOn' => request('as_on_date')])
                @endforeach
              @else
                @include('partials.aging-rows', ['rows' => $data, 'sub' => 'salesman', 'subCol' => true, 'pfx' => 'c', 'credit' => $hasCredit, 'dueCols' => true, 'shareRoute' => Route::has('aging-report.customer') ? 'aging-report.customer' : null, 'shareAsOn' => request('as_on_date')])
              @endif
              @if(!$count && !$byProvince)<tr data-kind="empty"><td colspan="{{ $span }}" class="mz-empty">No open balances for these filters.</td></tr>@endif
            </tbody>
            @if(abs((float) ($grandTotals['balance'] ?? 0)) > 0.0000001)
              <tfoot><tr data-kind="grand">
                <td @if($detail) colspan="3" @endif>Grand total</td>
                @if(!$detail)<td data-t=""></td>@endif
                @if($crCols)<td data-t=""></td><td data-t=""></td>@endif
                {!! $nf($grandTotals['balance'] ?? 0) !!}{!! $nf($grandTotals['due'] ?? 0) !!}{!! $nf($grandTotals['overdue'] ?? 0) !!}
                @foreach($cols as $k => $label){!! $nf($grandTotals[$k] ?? 0) !!}@endforeach
              </tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<style>
  #agShareBox { position:fixed; inset:0; z-index:1060; background:rgba(15,23,42,.45); display:none; align-items:flex-start; justify-content:center; padding:70px 14px; }
  #agShareBox .ags-in { width:min(460px,100%); background:#fff; border-radius:14px; box-shadow:0 24px 60px rgba(15,23,42,.3); overflow:hidden; }
  #agShareBox .ags-h { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; background:#4f46e5; color:#fff; }
  #agShareBox .ags-x { background:none; border:0; color:#fff; font-size:22px; line-height:1; cursor:pointer; }
  #agShareBox .ags-q { width:calc(100% - 24px); margin:12px; height:36px; border:1px solid #d9dce8; border-radius:9px; padding:0 10px; outline:none; }
  #agShareBox .ags-l { max-height:55vh; overflow:auto; padding:0 8px 10px; }
  #agShareBox .ags-l a { display:block; padding:9px 10px; border-radius:8px; color:#1f2937; text-decoration:none; font-weight:600; }
  #agShareBox .ags-l a:hover { background:#eef2ff; color:#4338ca; }
  #agShareBox .ags-none { padding:10px; color:#6b7280; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script>
var AG_CO = {!! json_encode($store->invoice_company_name ?? $store->name ?? 'Company') !!}, AG_ASON = {!! json_encode($asOn) !!};
function agPdf() { agingKit.pdf('value-table', 'Customer Ageing Report', AG_CO, AG_ASON); }
/* (2026-11-19) Email / WhatsApp: one customer's ageing page (Print / PDF / Email / WhatsApp). One customer on the
   screen: opens it; several: pick one from a list (type to find). */
function agShare() {
  var seen = {}, list = [];
  document.querySelectorAll('#value-table a.ag-share').forEach(function (a) {
    var tr = a.closest('tr'); if (!tr || tr.style.display === 'none' || seen[a.href]) return;
    seen[a.href] = 1; list.push({ name: tr.dataset.pname || tr.dataset.name || '', href: a.href });
  });
  if (!list.length) { alert('No customer with an open balance on the screen.'); return; }
  if (list.length === 1) { window.open(list[0].href, '_blank'); return; }
  var box = document.getElementById('agShareBox');
  if (!box) {
    box = document.createElement('div'); box.id = 'agShareBox';
    box.innerHTML = '<div class="ags-in"><div class="ags-h"><b>Email / WhatsApp: choose the customer</b><button type="button" class="ags-x">&times;</button></div>'
      + '<input type="text" class="ags-q" placeholder="Type to find…" autocomplete="off"><div class="ags-l"></div></div>';
    document.body.appendChild(box);
    box.addEventListener('click', function (e) { if (e.target === box || e.target.classList.contains('ags-x')) box.style.display = 'none'; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') box.style.display = 'none'; });
  }
  var l = box.querySelector('.ags-l'), q = box.querySelector('.ags-q');
  function draw() {
    var v = q.value.trim().toLowerCase();
    l.innerHTML = '';
    list.filter(function (c) { return !v || c.name.toLowerCase().indexOf(v) !== -1; }).forEach(function (c) {
      var a = document.createElement('a'); a.href = c.href; a.target = '_blank'; a.textContent = c.name;
      a.onclick = function () { box.style.display = 'none'; }; l.appendChild(a);
    });
    if (!l.children.length) l.innerHTML = '<div class="ags-none">No match</div>';
  }
  q.value = ''; q.oninput = draw; draw();
  box.style.display = 'flex'; setTimeout(function () { q.focus(); }, 30);
}
function agExcel() {   // same columns as the screen / PDF (incl. credit limit & days)
  agingKit.xlsx('value-table', 'Customer Ageing Report', AG_CO, AG_ASON);
}
$(function () {
  var form = document.getElementById('agingFilterForm');
  $(form).find('.ag-seg input, .ag-auto').on('change', function () { form.submit(); });
  if ($('#province_ids').length && $.fn.select2) {
    var $p = $('#province_ids').select2({ placeholder: 'All provinces', width: '100%' }), t = null;
    $p.on('select2:select', function (e) { if (e.params.data.id === 'all') $p.val(['all']).trigger('change.select2'); else $p.val(($p.val() || []).filter(function (v) { return v !== 'all'; })).trigger('change.select2'); });
    $p.on('change', function () { clearTimeout(t); t = setTimeout(function () { form.submit(); }, 400); });
  }
  agingKit.filter('agQ', 'value-table', 'agCnt', 'customers');
});
</script>
@endsection
