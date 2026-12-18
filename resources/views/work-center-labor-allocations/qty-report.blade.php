@extends('layouts.layout')
@section('content')
{{-- (2026-12-17) Labour qty report: qty (KG) per person for a period, ranked (MobizErpController@laborAlloc_qtyReport) --}}
@include('partials.mz-style')
@php
  $nl = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
  $max = collect($rows)->max('kg') ?: 1;
  $periods = ['month' => 'This month', 'last_month' => 'Last month', 'week' => 'This week', 'last_week' => 'Last week', 'custom' => 'Dates'];
  $rank = $rank ?? 'all';
  $ranks = ['all' => 'Overall', 'day' => 'Day shift', 'night' => 'Night shift'];
  $q = fn ($p) => array_filter(['period' => $p, 'work_center_id' => $wcId, 'shift_id' => $shiftId, 'rank' => $rank === 'all' ? null : $rank]);
  // the shift chosen stays only if it belongs to the ranking
  $qr = fn ($k) => array_filter(['period' => $period, 'from' => $period === 'custom' ? $from : null, 'to' => $period === 'custom' ? $to : null,
      'work_center_id' => $wcId, 'rank' => $k === 'all' ? null : $k, 'shift_id' => $k === 'all' ? $shiftId : null]);
  $wcName = optional($workCenters->firstWhere('id', $wcId))->name;
@endphp
<style>
  .lq-f { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; padding:12px 14px; }
  .lq-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .lq-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; min-width:150px; }
  .lq-seg { display:inline-flex; background:#f4f5fa; border-radius:10px; padding:3px; gap:2px; }
  .lq-seg a { height:28px; padding:0 12px; border-radius:7px; font-size:.8rem; font-weight:600; color:#475569 !important; display:inline-flex; align-items:center; text-decoration:none; }
  .lq-seg a.on { background:var(--accent); color:#fff !important; }
  .lq-dates { display:none; gap:8px; align-items:flex-end; } .lq-dates.on { display:flex; }
  .lq-podium { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px; margin-bottom:12px; }
  @media (max-width: 900px) { .lq-podium { grid-template-columns:minmax(0, 1fr); } }
  .lq-p { background:#fff; border:1px solid var(--line); border-radius:14px; padding:14px 16px; display:flex; gap:12px; align-items:center; }
  .lq-p .medal { width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:1.05rem; color:#fff; flex:none; }
  .lq-p.r1 { border-color:#f2d27a; background:linear-gradient(135deg, #fffaf0, #fff); } .lq-p.r1 .medal { background:#d4a017; }
  .lq-p.r2 .medal { background:#9aa5b1; } .lq-p.r3 .medal { background:#b87333; }
  .lq-p b { display:block; font-size:.95rem; color:var(--ink); }
  .lq-p .kg { font-size:1.35rem; font-weight:800; color:var(--ink); }
  .lq-p small { color:var(--muted); font-size:.75rem; }
  .lq-tbl { width:100%; border-collapse:collapse; font-size:.84rem; }
  .lq-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 12px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .lq-tbl td { padding:9px 12px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .lq-tbl .n { text-align:right; font-variant-numeric:tabular-nums; }
  .lq-tbl tr.emp { cursor:pointer; } .lq-tbl tr.emp:hover td { background:#fafaff; }
  .lq-rank { display:inline-flex; width:26px; height:26px; border-radius:50%; align-items:center; justify-content:center; font-weight:800; font-size:.76rem; background:#f1f5f9; color:#475569; }
  .lq-rank.r1 { background:#d4a017; color:#fff; } .lq-rank.r2 { background:#9aa5b1; color:#fff; } .lq-rank.r3 { background:#b87333; color:#fff; }
  .lq-bar { height:8px; border-radius:4px; background:#eef0f5; min-width:120px; overflow:hidden; } .lq-bar i { display:block; height:100%; background:var(--accent); border-radius:4px; }
  .lq-det td { background:#fbfbfe; padding:0 12px 10px 50px; }
  .lq-det table { width:auto; min-width:420px; font-size:.8rem; border-collapse:collapse; }
  .lq-det table td { padding:4px 14px 4px 0; border-bottom:1px dashed #eceef4; background:none; }
  .lq-empty { padding:30px; text-align:center; color:var(--muted); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Labour qty per person{{ $rank !== 'all' ? ' · ' . $ranks[$rank] : '' }}</h1>
          <p>The qty (KG) each person did, from the work center labour allocations — ranked for the period</p>
        </div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="lqExcel"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
          <a href="{{ route('work-center-labor-allocations.index') }}" class="mz-hb"><i class="mdi mdi-arrow-left"></i> Labour allocations</a>
        </div>
      </div>

      <form method="GET" action="{{ route('work-center-labor-allocations.qty-report') }}" class="mz-card lq-f" style="margin-bottom:12px">
        <div><label>Period</label>
          <div class="lq-seg">
            @foreach($periods as $k => $l)
              <a href="{{ $k === 'custom' ? '#' : route('work-center-labor-allocations.qty-report', $q($k)) }}" class="{{ $period === $k ? 'on' : '' }}" @if($k === 'custom') id="lqCustom" @endif>{{ $l }}</a>
            @endforeach
          </div>
        </div>
        <div><label>Ranking</label>
          <div class="lq-seg">
            @foreach($ranks as $k => $l)
              <a href="{{ route('work-center-labor-allocations.qty-report', $qr($k)) }}" class="{{ $rank === $k ? 'on' : '' }}" title="{{ $k === 'all' ? 'All shifts together' : ($k === 'day' ? 'Day and full-day shifts' : 'Night shifts') }}">{{ $l }}</a>
            @endforeach
          </div>
        </div>
        <input type="hidden" name="rank" value="{{ $rank === 'all' ? '' : $rank }}">
        <input type="hidden" name="period" id="lqPeriod" value="{{ $period }}">
        <div class="lq-dates {{ $period === 'custom' ? 'on' : '' }}" id="lqDates">
          <div><label>From</label><input type="date" class="fc" name="from" value="{{ $from }}"></div>
          <div><label>To</label><input type="date" class="fc" name="to" value="{{ $to }}"></div>
        </div>
        <div><label>Work center</label>
          <select class="fc" name="work_center_id" onchange="this.form.submit()">
            <option value="">All work centers</option>
            @foreach($workCenters as $w)
              <option value="{{ $w->id }}" {{ (string) $wcId === (string) $w->id ? 'selected' : '' }}>{{ $w->name }}{{ $hasQtyFlag && (int) $w->labour_qty_required === 1 ? ' (qty per person)' : '' }}</option>
            @endforeach
          </select></div>
        <div><label>Shift</label>
          <select class="fc" name="shift_id" onchange="this.form.submit()">
            <option value="">{{ $rank === 'all' ? 'All shifts' : 'All ' . strtolower($ranks[$rank]) . 's' }}</option>
            @foreach($shifts as $s)<option value="{{ $s->id }}" {{ (string) $shiftId === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
          </select></div>
        <div><button class="mz-btn pri" type="submit"><i class="mdi mdi-magnify"></i> Show</button></div>
      </form>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Period</span><b style="font-size:1.05rem">{{ sys_date($from) }}{{ $from !== $to ? ' – ' . sys_date($to) : '' }}</b><small>{{ $wcName ?: 'all work centers' }}</small></div>
        <div class="mz-kpi"><span>Total qty</span><b>{{ $nl($total) }} kg</b><small>{{ $days }} working day{{ $days === 1 ? '' : 's' }}</small></div>
        <div class="mz-kpi good"><span>People</span><b>{{ count($rows) }}</b><small>with qty in the period</small></div>
        <div class="mz-kpi amber"><span>Average per person</span><b>{{ count($rows) ? $nl($total / count($rows)) : 0 }} kg</b><small>in the period</small></div>
      </div>

      @if(count($rows))
        <div class="lq-podium">
          @foreach(array_slice($rows, 0, 3) as $r)
            <div class="lq-p r{{ $r['rank'] }}">
              <span class="medal">{{ $r['rank'] }}</span>
              <div style="min-width:0;flex:1">
                <b>{{ $r['name'] }}</b>
                <span class="kg">{{ $nl($r['kg']) }} kg</span>
                <small> · {{ $r['n_days'] }} day{{ $r['n_days'] === 1 ? '' : 's' }} · {{ $nl($r['avg']) }} kg/day</small>
              </div>
            </div>
          @endforeach
        </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Ranking{{ $rank !== 'all' ? ' · ' . $ranks[$rank] : ' · overall' }}</h3><small>click a person to see each day</small></div>
        <div class="mz-scroll">
          <table class="lq-tbl">
            <thead><tr><th style="width:56px">Rank</th><th>Employee</th><th class="n">Qty (kg)</th><th style="width:22%"></th><th class="n">Share</th><th class="n">Days</th><th class="n">Avg / day</th><th>Best day</th></tr></thead>
            <tbody>
              @forelse($rows as $r)
                <tr class="emp" data-i="{{ $loop->index }}">
                  <td><span class="lq-rank {{ $r['rank'] <= 3 ? 'r' . $r['rank'] : '' }}">{{ $r['rank'] }}</span></td>
                  <td><b>{{ $r['name'] }}</b></td>
                  <td class="n"><b>{{ $nl($r['kg']) }}</b></td>
                  <td><div class="lq-bar"><i style="width:{{ round($r['kg'] / $max * 100, 1) }}%"></i></div></td>
                  <td class="n">{{ $total > 0 ? number_format($r['kg'] / $total * 100, 1) : 0 }}%</td>
                  <td class="n">{{ $r['n_days'] }}</td>
                  <td class="n">{{ $nl($r['avg']) }}</td>
                  <td>{{ $r['best'] ? sys_date($r['best']['d']) . ' · ' . $nl($r['best']['kg']) . ' kg' : '—' }}</td>
                </tr>
                <tr class="lq-det" id="lqDet{{ $loop->index }}" hidden><td colspan="8">
                  <table>
                    @foreach($r['lines'] as $l)
                      <tr><td>{{ sys_date($l['d']) }}</td><td>{{ $l['shift'] }}</td><td>{{ $l['wc'] }}</td><td style="text-align:right"><b>{{ $nl($l['kg']) }} kg</b></td>
                        <td><a href="{{ route('work-center-labor-allocations.show', $l['m']) }}" target="_blank">Allocation</a></td></tr>
                    @endforeach
                  </table>
                </td></tr>
              @empty
                <tr><td colspan="8" class="lq-empty">No qty entered in this period.
                  @if($hasQtyFlag) The qty per person is asked on work centers set to "qty per person" (Work center settings).@endif</td></tr>
              @endforelse
            </tbody>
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
  document.querySelectorAll('tr.emp').forEach(function (tr) {
    tr.addEventListener('click', function () { var d = document.getElementById('lqDet' + tr.dataset.i); if (d) d.hidden = !d.hidden; });
  });
  var c = document.getElementById('lqCustom');
  if (c) c.addEventListener('click', function (e) {
    e.preventDefault();
    document.getElementById('lqPeriod').value = 'custom';
    document.getElementById('lqDates').classList.add('on');
    document.querySelectorAll('.lq-seg a').forEach(function (a) { a.classList.toggle('on', a === c); });
  });
  // a work center / shift change keeps the period; dates only count with "Dates"
  document.querySelector('.lq-f').addEventListener('submit', function () {
    if (document.getElementById('lqPeriod').value !== 'custom') document.querySelectorAll('#lqDates input').forEach(function (i) { i.disabled = true; });
  });

  var ROWS = @json($rows), FROM = @json($from), TO = @json($to);
  document.getElementById('lqExcel').addEventListener('click', function () {
    var t1 = [['Rank', 'Employee', 'Qty (kg)', 'Days', 'Avg per day (kg)', 'Best day', 'Best day (kg)']].concat(ROWS.map(function (r) {
      return [r.rank, r.name, r.kg, r.n_days, r.avg, r.best ? r.best.d : '', r.best ? r.best.kg : ''];
    }));
    var t2 = [['Employee', 'Date', 'Shift', 'Work center', 'Qty (kg)']];
    ROWS.forEach(function (r) { r.lines.forEach(function (l) { t2.push([r.name, l.d, l.shift || '', l.wc || '', l.kg]); }); });
    var name = 'Labour qty ' + FROM + (FROM !== TO ? ' to ' + TO : '');
    if (window.XLSX) {
      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(t1), 'Ranking');
      XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(t2), 'Per day');
      XLSX.writeFile(wb, name + '.xlsx');
    } else {
      var csv = t1.concat([[]], t2).map(function (row) { return row.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv' })); a.download = name + '.csv'; a.click();
    }
  });
})();
</script>
@endsection
