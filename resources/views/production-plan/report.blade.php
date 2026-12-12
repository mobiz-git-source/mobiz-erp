{{-- (2026-12-12) Production schedule report: what each production location makes on which day, how busy the lines are,
     and what needs attention. A4 landscape for print / PDF; "Share" saves a snapshot and gives a short link
     (30 days) for management. Data: MobizErpController::productionPlanner_reportData(). --}}
@php
  $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
  $fd = fn ($d, $f = 'd M') => $d ? \Carbon\Carbon::parse($d)->format($f) : '–';
  $dates = [];
  for ($d = \Carbon\Carbon::parse($from); $d->lte(\Carbon\Carbon::parse($to)); $d->addDay()) $dates[] = $d->toDateString();
  $nd = count($dates);
  $idx = array_flip($dates);
  $pri = $priorities;
  $logoFile = $store->logo ?? null;
  $logoUrl = empty($logoFile) ? null : (file_exists(public_path('uploads/store/' . $logoFile)) ? asset('uploads/store/' . $logoFile)
      : (config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $logoFile : null));
  $company = $store->invoice_company_name ?: ($store->name ?? '');
  $late = $orders->where('late', true);
  $urgent = $orders->where('priority', 2);
  $batches = $orders->whereNotNull('batch')->groupBy('batch');
  $attention = collect($insights)->whereIn('level', ['bad', 'warn'])->values();
  $locName = $loc ? ($locations->first()['name'] ?? '') : 'All production locations';
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Production schedule {{ $fd($from) }} – {{ $fd($to, 'd M Y') }}</title>
<style>
  :root { --ink:#1e1b4b; --ink2:#272366; --acc:#4f46e5; --lav:#a5a0ff; --line:#e8e8ef; --soft:#f6f6fb; --muted:#6b6a85; --red:#dc2626; --amber:#c2620a; --green:#0e7c6b; }
  * { box-sizing:border-box; }
  body { margin:0; background:#eef0f6; font:13px/1.45 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color:#1c1b2e; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  .tools { max-width:1180px; margin:14px auto 0; display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:0 12px; }
  .tools form { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
  .tools input, .tools select { height:34px; border:1px solid var(--line); border-radius:9px; padding:0 10px; font-size:13px; background:#fff; }
  .btn { height:34px; border-radius:9px; border:1px solid var(--line); background:#fff; color:var(--ink); font-weight:700; font-size:13px; padding:0 13px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
  .btn.pri { background:var(--ink); color:#fff; border-color:var(--ink); }
  .share { max-width:1180px; margin:8px auto 0; padding:0 12px; display:none; }
  .share.on { display:block; }
  .share div { background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 12px; display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .share input { flex:1; min-width:240px; height:34px; border:1px solid var(--line); border-radius:9px; padding:0 10px; font-size:13px; }
  .page { max-width:1180px; margin:12px auto 30px; background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(30,27,75,.08); }
  .head { position:relative; background:linear-gradient(135deg, var(--ink), var(--ink2)); color:#fff; padding:22px 26px 18px; overflow:hidden; }
  .head svg { position:absolute; right:0; top:0; height:100%; width:55%; }
  .head .row { position:relative; display:flex; justify-content:space-between; gap:16px; align-items:flex-start; }
  .head h1 { margin:0; font-size:22px; font-weight:800; letter-spacing:.01em; }
  .head .sub { color:#c9c6f5; margin-top:3px; font-size:13px; }
  .head .co { text-align:right; font-size:12px; color:#c9c6f5; }
  .head .co b { display:block; color:#fff; font-size:14px; }
  .head .co img { max-height:38px; max-width:140px; background:#fff; border-radius:8px; padding:4px 6px; margin-bottom:6px; }
  .kpis { position:relative; display:grid; grid-template-columns:repeat(6, minmax(0,1fr)); gap:10px; margin-top:16px; }
  .kpi { background:rgba(255,255,255,.08); border:1px solid rgba(165,160,255,.28); border-radius:12px; padding:9px 12px; }
  .kpi span { display:block; font-size:11px; color:#bdb9ef; font-weight:700; }
  .kpi b { display:block; font-size:21px; font-weight:800; }
  .kpi b small { font-size:12px; color:#bdb9ef; font-weight:600; margin-left:2px; }
  .kpi.bad b { color:#ffb4b4; } .kpi.warn b { color:#ffd58a; }
  .sec { padding:18px 26px 6px; }
  .sec h2 { margin:0 0 10px; font-size:15px; color:var(--ink); font-weight:800; display:flex; align-items:center; gap:8px; }
  .sec h2 small { font-weight:600; color:var(--muted); font-size:12px; }
  .busy { display:grid; grid-template-columns:200px 70px minmax(0,1fr); gap:6px 12px; align-items:center; }
  .busy .nm { font-weight:700; color:var(--ink); }
  .busy .nm small { display:block; color:var(--muted); font-weight:600; font-size:11px; }
  .busy .pc { font-size:18px; font-weight:800; color:var(--ink); }
  .strip { display:grid; gap:2px; }
  .strip i { display:block; height:22px; border-radius:4px; position:relative; }
  .strip i.off { background:repeating-linear-gradient(135deg, #f7f7fb 0 4px, #eeeef4 4px 8px); }
  .days { display:grid; gap:2px; font-size:9.5px; color:var(--muted); text-align:center; margin-left:282px; margin-bottom:4px; }
  .legend { display:flex; gap:12px; font-size:11px; color:var(--muted); margin-top:8px; flex-wrap:wrap; }
  .legend i { display:inline-block; width:11px; height:11px; border-radius:3px; margin-right:4px; vertical-align:-1px; }
  .gantt { border:1px solid var(--line); border-radius:12px; overflow:hidden; }
  .g-row { display:grid; grid-template-columns:200px minmax(0,1fr); border-bottom:1px solid #f1f1f6; }
  .g-row:last-child { border-bottom:0; }
  .g-row .lb { padding:6px 10px; font-size:11.5px; font-weight:700; color:var(--ink); border-right:1px solid var(--line); background:#fbfbfe; }
  .g-row .lb small { display:block; color:var(--muted); font-weight:600; }
  .g-row.hd .lb { background:#fff; color:var(--muted); font-size:10px; }
  .g-track { position:relative; display:grid; }
  .g-track .c { border-right:1px solid #f4f4f8; }
  .g-track .c.off { background:repeating-linear-gradient(135deg, #fcfcfe 0 4px, #f4f4f9 4px 8px); }
  .g-track .dh { text-align:center; font-size:9.5px; color:var(--muted); padding:4px 0; border-right:1px solid #f4f4f8; }
  .g-track .dh b { display:block; font-size:11px; color:var(--ink); }
  .bar { position:absolute; height:20px; border-radius:6px; color:#fff; font-size:10.5px; font-weight:700; padding:0 6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; line-height:20px; }
  .bar.p0 { background:linear-gradient(90deg, #4f46e5, #6d5dfc); } .bar.p1 { background:linear-gradient(90deg, #c2620a, #e0891b); } .bar.p2 { background:linear-gradient(90deg, #c81e1e, #ef4444); }
  .bar.late { box-shadow:0 0 0 2px #ef4444; }
  table { width:100%; border-collapse:collapse; font-size:12px; }
  th { text-align:left; font-size:10px; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); padding:7px 8px; border-bottom:1px solid var(--line); background:#f8f9fc; }
  td { padding:7px 8px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
  td small { color:var(--muted); }
  .n { text-align:right; white-space:nowrap; }
  .pill { display:inline-block; padding:1px 8px; border-radius:999px; font-size:10.5px; font-weight:800; white-space:nowrap; }
  .pill.p0 { background:#eef0ff; color:#3730a3; } .pill.p1 { background:#fff4e0; color:#92400e; } .pill.p2 { background:#fdecec; color:#991b1b; }
  .pill.ok { background:#e3f6f2; color:var(--green); } .pill.bad { background:#fdecec; color:#991b1b; }
  .att { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px; }
  .att div { border:1px solid var(--line); border-radius:10px; padding:8px 11px; border-left:4px solid var(--amber); }
  .att div.bad { border-left-color:var(--red); }
  .att b { display:block; color:var(--ink); font-size:12.5px; } .att p { margin:2px 0 0; color:var(--muted); font-size:11.5px; }
  .foot { padding:14px 26px 20px; font-size:11px; color:var(--muted); display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; }
  .empty { padding:18px; text-align:center; color:var(--muted); }
  @media (max-width:800px) { .kpis { grid-template-columns:repeat(2, minmax(0,1fr)); } .busy { grid-template-columns:1fr 60px; } .busy .strip { grid-column:1 / -1; } .days { display:none; } .att { grid-template-columns:1fr; } .gantt { overflow-x:auto; } .g-row { min-width:900px; } }
  @media print {
    @page { size:A4 landscape; margin:10mm; }
    body { background:#fff; font-size:11px; }
    .tools, .share { display:none !important; }
    .page { margin:0; box-shadow:none; border-radius:0; max-width:none; }
    .sec { break-inside:avoid; }
    tr { break-inside:avoid; }
  }
</style>
</head>
<body>
@unless($shared)
  <div class="tools">
    <form method="GET" action="{{ route('production-plan.report') }}">
      <input type="date" name="from" value="{{ $from }}" aria-label="From"> <input type="date" name="to" value="{{ $to }}" aria-label="To">
      <select name="loc" aria-label="Location"><option value="">All locations</option>
        @foreach(\App\Models\Warehouse::Store()->where('location', 'Production')->orderBy('name')->get(['id', 'name']) as $w)
          <option value="{{ $w->id }}" @selected($loc === $w->id)>{{ $w->name }}</option>
        @endforeach
      </select>
      <button class="btn" type="submit">Show</button>
    </form>
    <span style="flex:1"></span>
    <button class="btn" type="button" onclick="window.print()">🖨 Print / PDF</button>
    <button class="btn pri" type="button" id="shareBtn">🔗 Share with management</button>
    <a class="btn" href="{{ route('production-plan.index') }}">Back to planner</a>
  </div>
  <div class="share" id="shareBox"><div>
    <input id="shareUrl" readonly>
    <button class="btn" type="button" id="copyBtn">Copy link</button>
    <a class="btn" id="waBtn" target="_blank" rel="noopener">WhatsApp</a>
    <a class="btn" id="mailBtn">Email</a>
    <small style="color:var(--muted)">A copy of this report as it is now. The link works for 30 days, no login needed.</small>
  </div></div>
@endunless

<div class="page">
  <div class="head">
    <svg viewBox="0 0 600 160" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
      <g fill="none" stroke="#a5a0ff"><circle cx="560" cy="20" r="120" stroke-opacity=".10"/><circle cx="560" cy="20" r="84" stroke-opacity=".16"/><circle cx="560" cy="20" r="50" stroke-opacity=".24" stroke-dasharray="3 6"/></g>
      <polyline points="0,140 140,96 260,112 380,60 600,80" fill="none" stroke="#7c6cff" stroke-opacity=".35" stroke-width="1.4"/>
      <circle cx="380" cy="60" r="3" fill="#a5a0ff"/><circle cx="380" cy="60" r="9" fill="#a5a0ff" fill-opacity=".18"/>
    </svg>
    <div class="row">
      <div>
        <h1>Production schedule</h1>
        <div class="sub">{{ $fd($from, 'D d M') }} – {{ $fd($to, 'D d M Y') }} · {{ $locName }}</div>
      </div>
      <div class="co">@if($logoUrl)<img src="{{ $logoUrl }}" alt=""><br>@endif<b>{{ $company }}</b>Made {{ $made }}{{ $by ? ' by ' . $by : '' }}</div>
    </div>
    <div class="kpis">
      <div class="kpi"><span>Orders in this period</span><b>{{ $orders->count() }}</b></div>
      <div class="kpi"><span>Lines booked</span><b>{{ $busy_all }}<small>%</small></b></div>
      <div class="kpi {{ $late->count() ? 'bad' : '' }}"><span>At risk of being late</span><b>{{ $late->count() }}</b></div>
      <div class="kpi {{ $urgent->count() ? 'warn' : '' }}"><span>Urgent</span><b>{{ $urgent->count() }}</b></div>
      <div class="kpi"><span>Changeovers saved</span><b>{{ $batches->sum(fn ($b) => $b->count() - 1) }}<small>{{ $batches->count() ? $batches->count() . ' clubbed' : '' }}</small></b></div>
      <div class="kpi {{ $kpi['waiting'] ? 'warn' : '' }}"><span>Sales order lines waiting</span><b>{{ $kpi['waiting'] }}</b></div>
    </div>
  </div>

  <div class="sec">
    <h2>How busy the lines are <small>share of each working day that is booked</small></h2>
    @if($locations->isEmpty())
      <div class="empty">No production locations.</div>
    @else
      <div class="days" style="grid-template-columns:repeat({{ $nd }}, minmax(0,1fr))">
        @foreach($dates as $d)<span>{{ \Carbon\Carbon::parse($d)->format('D') }}<br><b style="color:var(--ink)">{{ \Carbon\Carbon::parse($d)->format('j') }}</b></span>@endforeach
      </div>
      <div class="busy">
        @foreach($locations as $l)
          <div class="nm">{{ $l['name'] }}<small>{{ $l['lines'] }} line{{ $l['lines'] > 1 ? 's' : '' }}</small></div>
          <div class="pc">{{ $busy[$l['id']] ?? 0 }}%</div>
          <div class="strip" style="grid-template-columns:repeat({{ $nd }}, minmax(0,1fr))">
            @foreach($dates as $d)
              @php $u = $util[$l['id']][$d] ?? null; @endphp
              @if($u === null)<i class="off" title="{{ $fd($d) }}: not a working day"></i>
              @else
                @php $c = $u > 1.001 ? '#ef4444' : ($u > .85 ? '#4f46e5' : ($u > .5 ? '#7c6cff' : ($u > .01 ? '#c7c4f5' : '#efeefa'))); @endphp
                <i style="background:{{ $c }}" title="{{ $fd($d) }}: {{ round($u * 100) }}% booked"></i>
              @endif
            @endforeach
          </div>
        @endforeach
      </div>
      <div class="legend"><span><i style="background:#efeefa"></i>Free</span><span><i style="background:#c7c4f5"></i>Under half</span><span><i style="background:#7c6cff"></i>Busy</span>
        <span><i style="background:#4f46e5"></i>Full</span><span><i style="background:#ef4444"></i>Overbooked</span><span><i style="background:repeating-linear-gradient(135deg,#f7f7fb 0 3px,#e5e5ee 3px 6px)"></i>Not working</span></div>
    @endif
  </div>

  @if($attention->isNotEmpty())
  <div class="sec">
    <h2>Needs attention</h2>
    <div class="att">@foreach($attention as $a)<div class="{{ $a['level'] }}"><b>{{ $a['title'] }}</b><p>{{ $a['text'] }}</p></div>@endforeach</div>
  </div>
  @endif

  <div class="sec">
    <h2>Schedule <small>by location and line</small></h2>
    @if($orders->isEmpty())
      <div class="empty">Nothing is planned in these dates.</div>
    @else
    <div class="gantt">
      <div class="g-row hd"><div class="lb">LOCATION / LINE</div>
        <div class="g-track" style="grid-template-columns:repeat({{ $nd }}, minmax(0,1fr))">@foreach($dates as $d)<div class="dh">{{ \Carbon\Carbon::parse($d)->format('D') }}<b>{{ \Carbon\Carbon::parse($d)->format('j') }}</b></div>@endforeach</div></div>
      @foreach($locations as $l)
        @for($line = 1; $line <= $l['lines']; $line++)
          @php
            $os = $orders->filter(fn ($o) => $o['loc'] === $l['id'] && $o['line'] === $line)->values();
            $lanes = []; $pos = [];
            foreach ($os as $o) {
              $s = $idx[max($o['start'], $from)] ?? 0; $e = $idx[min($o['end'], $to)] ?? ($nd - 1);
              $lane = null; foreach ($lanes as $k => $endAt) { if ($endAt < $s) { $lane = $k; break; } }
              if ($lane === null) { $lanes[] = $e; $lane = count($lanes) - 1; } else { $lanes[$lane] = $e; }
              $pos[] = [$o, $s, $e, $lane];
            }
            $h = max(1, count($lanes)) * 24 + 6;
          @endphp
          @if($os->isNotEmpty() || $l['lines'] <= 3)
          <div class="g-row"><div class="lb">{{ $l['name'] }}<small>Line {{ $line }}</small></div>
            <div class="g-track" style="grid-template-columns:repeat({{ $nd }}, minmax(0,1fr));height:{{ $h }}px">
              @foreach($dates as $d)<div class="c {{ in_array(\Carbon\Carbon::parse($d)->isoWeekday(), $l['days'], true) ? '' : 'off' }}"></div>@endforeach
              @foreach($pos as [$o, $s, $e, $lane])
                <div class="bar p{{ $o['priority'] }} {{ $o['late'] ? 'late' : '' }}" style="left:calc({{ $s }} / {{ $nd }} * 100% + 2px);width:calc({{ $e - $s + 1 }} / {{ $nd }} * 100% - 4px);top:{{ 3 + $lane * 24 }}px"
                     title="{{ $o['no'] }} · {{ $o['product'] }}">{{ $o['batch'] ? '⛓ ' : '' }}{{ $o['product'] }} · {{ $n($o['remaining']) }}</div>
              @endforeach
            </div></div>
          @endif
        @endfor
      @endforeach
    </div>
    <div class="legend"><span><i style="background:#4f46e5"></i>Normal</span><span><i style="background:#e0891b"></i>High</span><span><i style="background:#ef4444"></i>Urgent</span>
      <span><i style="background:#fff;box-shadow:0 0 0 2px #ef4444"></i>Late risk</span><span>⛓ Same item run together</span></div>
    @endif
  </div>

  @if($orders->isNotEmpty())
  <div class="sec">
    <h2>Orders <small>{{ $orders->count() }}, in start order</small></h2>
    <table>
      <thead><tr><th>Order</th><th>Product</th><th class="n">To make</th><th>Location</th><th>Start</th><th>Finish</th><th>Needed by</th><th>Priority</th><th>On time</th></tr></thead>
      <tbody>
        @foreach($orders->sortBy([['start', 'asc'], ['loc_name', 'asc']]) as $o)
          <tr>
            <td><b>{{ $o['no'] }}</b>@if($o['sos'])<br><small>{{ $o['sos'] }}</small>@endif</td>
            <td>{{ $o['product'] }}@if($o['customers'])<br><small>{{ $o['customers'] }}</small>@endif</td>
            <td class="n">{{ $n($o['remaining']) }} <small>{{ $o['unit'] }}</small>@if($o['produced'] > 0)<br><small>{{ $n($o['produced']) }} made</small>@endif</td>
            <td>{{ $o['loc_name'] }}<br><small>Line {{ $o['line'] }}{{ $o['batch'] ? ' · clubbed' : '' }}</small></td>
            <td>{{ $fd($o['start'], 'D d M') }}</td><td>{{ $fd($o['end'], 'D d M') }}</td>
            <td>{{ $o['due'] ? $fd($o['due'], 'd M') : '–' }}</td>
            <td><span class="pill p{{ $o['priority'] }}">{{ $pri[$o['priority']] }}</span></td>
            <td>@if(!$o['due'])<small>–</small>@elseif($o['late'])<span class="pill bad">{{ $o['late_days'] }} day{{ $o['late_days'] > 1 ? 's' : '' }} late</span>@else<span class="pill ok">On time</span>@endif</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif

  <div class="foot"><span>{{ $company }} · Production schedule {{ $fd($from) }} – {{ $fd($to, 'd M Y') }}</span><span>Planned on the lines and working days of each location; urgent orders first, the same items run together.</span></div>
</div>

@unless($shared)
<script>
(function () {
  const btn = document.getElementById('shareBtn');
  btn.addEventListener('click', async () => {
    btn.disabled = true; btn.textContent = 'Making the link…';
    try {
      const r = await fetch(@json(route('production-plan.report.share')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
        body: JSON.stringify({ from: @json($from), to: @json($to), loc: @json($loc) }) });
      const j = await r.json();
      if (!r.ok || !j.success) throw new Error(j.message || 'Could not make the link.');
      document.getElementById('shareUrl').value = j.url;
      document.getElementById('waBtn').href = 'https://wa.me/?text=' + encodeURIComponent(j.text);
      document.getElementById('mailBtn').href = 'mailto:?subject=' + encodeURIComponent(@json('Production schedule ' . $fd($from) . ' – ' . $fd($to, 'd M Y'))) + '&body=' + encodeURIComponent(j.text);
      document.getElementById('shareBox').classList.add('on');
      btn.textContent = '🔗 Link ready';
    } catch (e) { alert(e.message); btn.textContent = '🔗 Share with management'; }
    btn.disabled = false;
  });
  document.getElementById('copyBtn').addEventListener('click', () => {
    const i = document.getElementById('shareUrl'); i.select();
    (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(() => document.execCommand('copy'));
    document.getElementById('copyBtn').textContent = 'Copied';
  });
})();
</script>
@endunless
</body>
</html>
