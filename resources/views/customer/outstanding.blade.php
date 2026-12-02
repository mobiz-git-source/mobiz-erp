@extends('layouts.layout')
@section('content')
@php
  // (2026-11-16) modern ageing summary - same data and filters as before (main_customer_outstanding)
  $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
  $fmt = fn ($v) => number_format((float) $v, $dec);
  $asOn = request('as_on_date', \Carbon\Carbon::now()->toDateString());
  $agB = $agingBuckets ?? aging_buckets();   // (2026-11-29) this company's age buckets
  $bk = collect($agB)->map(fn ($b) => str_replace('–', '-', $b['label']))->all();
@endphp
@include('partials.mz-style')
<style>
  .co-bar { display:grid; grid-template-columns:2fr repeat(5, minmax(0, 1fr)) auto; gap:10px; padding:14px 16px; border-bottom:1px solid var(--line); align-items:end; }
  .co-bar label { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .co-bar .fc { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .co-bar .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .co-kpis { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:12px; margin-bottom:14px; }
  .co-k { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 16px; }
  .co-k span { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .co-k b { display:block; font-size:1.2rem; font-weight:800; margin-top:2px; font-variant-numeric:tabular-nums; }
  .co-k.acc b { color:var(--accent); } .co-k.warn b { color:#b45309; } .co-k.bad b { color:#b91c1c; }
  .co-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.82rem; }
  .co-tbl th { position:sticky; top:0; z-index:2; background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .co-tbl td { padding:9px 10px; border-bottom:1px solid #f1f3f8; }
  .co-tbl tbody tr:hover td { background:#fafbff; }
  .co-tbl .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .co-tbl td.n.z { color:#cbd5e1; }
  .co-tbl td.n.neg { color:#b91c1c; }
  .co-tbl tfoot td { font-weight:800; background:#f8f9fc; border-top:1.5px solid var(--line); position:sticky; bottom:0; }
  @media (max-width: 1200px) { .co-bar { grid-template-columns:repeat(3, 1fr); } .co-kpis { grid-template-columns:repeat(3, 1fr) !important; } }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Ageing summary</h1><p>Customer balances by age as on {{ sys_date($asOn) }} · {{ count($results) }} {{ count($results) == 1 ? 'party' : 'parties' }}</p></div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="coXls"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
          @include('partials.back-link', ['url' => route('customer.index')])
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="co-kpis" style="grid-template-columns:repeat({{ count($bk) + 1 }}, minmax(0, 1fr))">
        <div class="co-k acc"><span>Balance</span><b>{{ $fmt($total['total']) }}</b></div>
        @foreach($bk as $k => $lbl)
          <div class="co-k {{ !empty($agB[$k]['late']) ? 'bad' : (($agB[$k]['heat'] ?? '') === 'h2' ? 'warn' : '') }}"><span>{{ $lbl }} days</span><b>{{ $fmt($total[$k] ?? 0) }}</b></div>
        @endforeach
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form method="GET" action="{{ url('customer-outstanding') }}" class="co-bar">
          <div><label for="search">Name or code</label><input type="text" name="search" id="search" class="fc" value="{{ $searchQuery }}" placeholder="Search by name or code"></div>
          <div><label for="filter_stock">Balance</label>
            <select name="filter_stock" id="filter_stock" class="fc" onchange="this.form.submit()">
              <option value="all" {{ $filterStock == 'all' ? 'selected' : '' }}>All</option>
              <option value="zero" {{ $filterStock == 'zero' ? 'selected' : '' }}>Zero balance</option>
              <option value="negative" {{ $filterStock == 'negative' ? 'selected' : '' }}>Negative balance</option>
              <option value="positive" {{ $filterStock == 'positive' ? 'selected' : '' }}>In balance</option>
            </select></div>
          <div><label for="user_id">User</label>
            <select name="user_id" id="user_id" class="fc" onchange="this.form.submit()">
              <option value="all">All</option>
              @foreach($user as $use)<option value="{{ $use->id }}" {{ request('user_id') == $use->id ? 'selected' : '' }}>{{ $use->name }}</option>@endforeach
            </select></div>
          <div><label for="group_id">Group</label>
            <select name="group_id" id="group_id" class="fc" onchange="this.form.submit()">
              <option value="all">All</option>
              @foreach($customerGroup as $group)<option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>@endforeach
            </select></div>
          <div><label for="report_type">Report type</label>
            <select name="report_type" id="report_type" class="fc" onchange="this.form.submit()">
              <option value="All" {{ $filterStockType == 'All' ? 'selected' : '' }}>All</option>
              <option value="Receivable" {{ $filterStockType == 'Receivable' ? 'selected' : '' }}>Receivable</option>
              <option value="Payable" {{ $filterStockType == 'Payable' ? 'selected' : '' }}>Payable</option>
            </select></div>
          <div><label for="as_on_date">As on date</label><input type="date" name="as_on_date" id="as_on_date" class="fc" value="{{ $asOn }}" onchange="this.form.submit()"></div>
          <div><button type="submit" class="mz-btn" style="height:38px"><i class="mdi mdi-magnify"></i> Search</button></div>
        </form>

        <div class="mz-scroll" style="max-height:calc(100vh - 380px); overflow:auto">
          <table class="co-tbl" id="value-table">
            <thead><tr>
              <th>#</th><th>Name</th><th class="n">Balance</th>
              @foreach($bk as $lbl)<th class="n">{{ $lbl }}</th>@endforeach
            </tr></thead>
            <tbody>
              @forelse($results as $key => $result)
                <tr id="{{ $result['id'] }}">
                  <td style="color:#9ca3af">{{ $key + 1 }}</td>
                  <td style="font-weight:700">{{ $result['name'] }}</td>
                  @foreach(array_merge(['total' => ''], $bk) as $k => $x)
                    @php $v = (float) ($result['aging'][$k] ?? 0); @endphp
                    <td class="n {{ $v == 0 ? 'z' : ($v < 0 ? 'neg' : '') }}" data-v="{{ $v }}">{{ $fmt($v) }}</td>
                  @endforeach
                </tr>
              @empty
                <tr><td colspan="8"><div class="mz-empty">No records found.</div></td></tr>
              @endforelse
            </tbody>
            @if(count($results))
              <tfoot><tr>
                <td></td><td>Total</td>
                @foreach(array_merge(['total' => ''], $bk) as $k => $x)<td class="n" data-v="{{ (float) $total[$k] }}">{{ $fmt($total[$k]) }}</td>@endforeach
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
<script>
(function () {
  var DEC = {{ $dec }}, AS_ON = {!! json_encode(sys_date($asOn)) !!};
  document.getElementById('coXls').addEventListener('click', function xls() {
    if (!window.ExcelJS) {
      var sc = document.createElement('script');
      sc.src = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js';
      sc.onload = xls; sc.onerror = function () { alert('The Excel library could not load. Check the internet connection and try again.'); };
      document.head.appendChild(sc); return;
    }
    var t = document.getElementById('value-table'), H = Array.prototype.map.call(t.tHead.rows[0].cells, function (c) { return c.textContent.trim(); });
    var nf = '#,##0' + (DEC ? '.' + '0'.repeat(DEC) : '') + ';[Red]-#,##0' + (DEC ? '.' + '0'.repeat(DEC) : '') + ';"-"';
    var thin = { style: 'thin', color: { argb: 'FFD9DEEA' } }, box = { top: thin, left: thin, bottom: thin, right: thin };
    var wb = new ExcelJS.Workbook(), ws = wb.addWorksheet('Ageing', { views: [{ state: 'frozen', ySplit: 4 }], pageSetup: { orientation: 'landscape', paperSize: 9, fitToPage: true, fitToWidth: 1, fitToHeight: 0 } });
    ws.mergeCells(1, 1, 1, H.length); ws.getCell(1, 1).value = 'Customer ageing summary'; ws.getCell(1, 1).font = { bold: true, size: 13, color: { argb: 'FF312E81' } };
    ws.mergeCells(2, 1, 2, H.length); ws.getCell(2, 1).value = 'As on ' + AS_ON; ws.getCell(2, 1).font = { italic: true, size: 9, color: { argb: 'FF6B7280' } };
    var hr = ws.getRow(4); hr.values = H;
    hr.eachCell(function (c, i) { c.font = { bold: true, color: { argb: 'FFFFFFFF' } }; c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF312E81' } }; c.border = box; c.alignment = { horizontal: i > 2 ? 'right' : 'left' }; });
    ws.autoFilter = { from: { row: 4, column: 1 }, to: { row: 4, column: H.length } };
    var r = 5;
    var put = function (tr, bold) {
      var x = ws.getRow(r++);
      x.values = Array.prototype.map.call(tr.cells, function (c, i) { return i < 2 ? (i === 0 && !bold ? +c.textContent || c.textContent.trim() : c.textContent.trim()) : +c.dataset.v; });
      x.eachCell({ includeEmpty: true }, function (c, i) { c.border = box; if (i > 2) c.numFmt = nf; if (bold) { c.font = { bold: true }; c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF3F4F6' } }; } });
    };
    Array.prototype.forEach.call(t.tBodies[0].rows, function (tr) { if (tr.cells.length === H.length) put(tr, false); });
    if (t.tFoot) put(t.tFoot.rows[0], true);
    [6, 40, 16, 15, 15, 15, 15, 15].forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
    wb.xlsx.writeBuffer().then(function (buf) {
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }));
      a.download = 'Customer_Ageing_Summary_' + {!! json_encode($asOn) !!} + '.xlsx'; a.click();
    });
  });
})();
</script>
@endsection
