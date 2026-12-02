@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $q = function ($v) { $s = rtrim(rtrim(number_format(round((float) $v, 3), 3, '.', ''), '0'), '.'); return ($s === '' || $s === '-0') ? '0' : $s; };
    $adjusted = (int) $st->adjusted_status === 1;
    $cancelled = $st->status === 'Cancelled';
    $toAdjust = !$adjusted && !$cancelled && $st->status === 'Complete';
    [$label, $pill] = $cancelled ? ['Cancelled', 'bad'] : ($adjusted ? ['Adjusted', 'ok'] : ($toAdjust ? ['Counted · to adjust', 'due'] : ['Counting', 'pend']));
    $lines = $rows->map(function ($d) {
        $sys = (float) ($d->van_stock ?? $d->warehouse_qty ?? 0);
        $diff = round((float) $d->quantity - $sys, 3);
        $missing = (int) $d->is_missing === 1;
        $kind = $missing ? 'missing' : (abs($diff) <= 0.001 ? 'match' : ($sys <= 0.0001 ? 'unknown' : 'diff'));
        return ['d' => $d, 'sys' => $sys, 'diff' => $diff, 'kind' => $kind];
    });
    $cnt = fn ($k) => $lines->where('kind', $k)->count();
    $kindLabel = ['match' => ['Matches', 'ok'], 'diff' => ['Difference', 'due'], 'unknown' => ['Not in system', 'pend'], 'missing' => ['Not scanned', 'bad']];
@endphp
<style>
  .pill.pend { background:var(--amber-soft); color:var(--amber); } .pill.due { background:#eef0ff; color:var(--accent); } .pill.bad { background:var(--bad-soft); color:var(--bad); }
  .sv-f { display:flex; flex-wrap:wrap; gap:6px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .sv-chip { height:30px; padding:0 12px; border-radius:999px; border:1px solid var(--line); background:#fff; font-size:.78rem; font-weight:600; color:#475569; cursor:pointer; }
  .sv-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .sv-f .fc { height:30px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.8rem; margin-left:auto; width:220px; }
  .mz-tbl td.pos { color:var(--good); font-weight:700; } .mz-tbl td.neg { color:var(--bad); font-weight:700; }
  .mz-tbl tr.k-missing td { background:#fff8f1; } .mz-tbl tr.k-unknown td { background:#fffbea; }
  .mz-sub2 { display:block; font-size:.7rem; color:var(--muted); }
  .sv-act { display:flex; gap:8px; flex-wrap:wrap; align-items:center; padding:12px 14px; border-top:1px solid var(--line); }
  .sv-act form { margin:0; }
  .sv-btn { height:36px; padding:0 16px; border-radius:9px; font-weight:600; font-size:.84rem; display:inline-flex; align-items:center; gap:5px; cursor:pointer; border:1px solid var(--line); background:#fff; color:var(--ink); }
  .sv-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff; }
  .sv-btn.ok { background:var(--good); border-color:var(--good); color:#fff; }
  .sv-btn.del { color:var(--bad); border-color:#f3d3d3; }
  .sv-btn[disabled] { opacity:.6; pointer-events:none; }
  details.sv-scans summary { cursor:pointer; padding:10px 14px; font-weight:600; font-size:.84rem; }
  .mz-kpi.bad b { color:var(--bad); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $st->invoice_no }} &middot; {{ $warehouseName ?? 'Warehouse' }}</h1>
          <p>Warehouse stock take &middot; {{ sys_date($st->in_date) }} &middot; by {{ $userName ?? '–' }} &middot; <span class="pill {{ $pill }}" style="vertical-align:1px">{{ $label }}</span></p>
        </div>
        <div class="mz-right">
          <a href="{{ route('warehouse.stocktake.detail.export', $st->id) }}" class="mz-hb"><i class="mdi mdi-file-excel-outline"></i> Excel</a>
          @include('partials.back-link', ['url' => route('warehouse-stock-tacke.index')])
        </div>
      </div>

      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = Session::get('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if($m = Session::get('info'))<div class="mz-alert info">{{ $m }}</div>@endif
      @if($errors->any())<div class="mz-alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      @if($counting)
        <div class="mz-alert info">
          <b>Counting.</b> The app scans into {{ $st->invoice_no }}; this page shows the scans so far against system stock (refresh to update).
          When scanning is finished, <b>Complete count</b> — then the differences can be adjusted.
        </div>
      @elseif($toAdjust)
        <div class="mz-alert info"><b>Count completed.</b> Review the differences below, then <b>Adjust stock</b>. Stock moves per batch and expiry; batches not scanned are written off.</div>
      @endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Scans</span><b>{{ number_format((int) ($scanTotals->scans ?? 0)) }}</b>
          <small>@if($scanTotals && $scanTotals->scans) qty {{ $q($scanTotals->qty) }} · {{ $scanTotals->users }} user(s) · last {{ \Carbon\Carbon::parse($scanTotals->last_scan)->diffForHumans() }} @else nothing scanned yet @endif</small></div>
        <div class="mz-kpi good"><span>Matching</span><b>{{ $cnt('match') }}</b><small>of {{ $lines->where('kind', '!=', 'missing')->count() }} counted lines</small></div>
        @if($cnt('diff'))<div class="mz-kpi"><span>Differences</span><b>{{ $cnt('diff') }}</b><small>counted ≠ system</small></div>@endif
        @if($cnt('unknown'))<div class="mz-kpi amber"><span>Not in system</span><b>{{ $cnt('unknown') }}</b><small>scanned batch the system has no stock of</small></div>@endif
        @if($cnt('missing'))<div class="mz-kpi bad"><span>Not scanned</span><b>{{ $cnt('missing') }}</b><small>in stock but not scanned{{ $adjusted ? ' — written off' : ' — will be written off' }}</small></div>@endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="sv-f">
          <button type="button" class="sv-chip on" data-k="">All ({{ $lines->count() }})</button>
          @foreach(['diff', 'unknown', 'missing', 'match'] as $k)
            @if($cnt($k))<button type="button" class="sv-chip" data-k="{{ $k }}">{{ $kindLabel[$k][0] }} ({{ $cnt($k) }})</button>@endif
          @endforeach
          <input type="search" class="fc" id="svSearch" placeholder="Search product, batch…">
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="svTable">
            <thead><tr><th>Product</th><th>Unit</th><th>Batch</th><th>Expiry</th><th class="n">Counted</th><th class="n">System</th><th class="n">Difference</th><th>Line</th></tr></thead>
            <tbody>
              @forelse($lines as $l)
                @php $d = $l['d']; $pname = $productNames[$d->item_id] ?? ('#' . $d->item_id); @endphp
                <tr class="k-{{ $l['kind'] }}" data-k="{{ $l['kind'] }}" data-text="{{ strtolower($pname . ' ' . $d->batch) }}">
                  <td class="wrap"><b>{{ $pname }}</b>@if(!empty($d->scans))<span class="mz-sub2">{{ $d->scans }} scan(s)</span>@endif</td>
                  <td>{{ $unitNames[$d->unit] ?? '' }}</td>
                  <td>{{ $d->batch ?: '–' }}</td>
                  <td>{{ $d->expiry ? sys_date($d->expiry) : '–' }}</td>
                  <td class="n">{{ $l['kind'] === 'missing' ? '–' : $q($d->quantity) }}</td>
                  <td class="n">{{ $q($l['sys']) }}</td>
                  <td class="n {{ $l['diff'] > 0.001 ? 'pos' : ($l['diff'] < -0.001 ? 'neg' : '') }}">{{ $l['diff'] > 0.001 ? '+' : '' }}{{ $q($l['diff']) }}</td>
                  <td><span class="pill {{ $kindLabel[$l['kind']][1] }}">{{ $kindLabel[$l['kind']][0] }}</span></td>
                </tr>
              @empty
                <tr><td colspan="8" class="mz-empty">{{ $counting ? 'Nothing scanned yet — scan with the app into ' . $st->invoice_no : 'No lines' }}</td></tr>
              @endforelse
              <tr id="svNone" style="display:none"><td colspan="8" class="mz-empty">Nothing matches</td></tr>
            </tbody>
          </table>
        </div>

        @if(!$adjusted && !$cancelled)
          <div class="sv-act">
            @if($counting)
              <form method="post" action="{{ route('warehouse-stock-tacke-complete', $st->id) }}"
                    onsubmit="if (!confirm('Complete the count of {{ $st->invoice_no }}? The scans become the counted lines; {{ $cnt('missing') }} batch(es) in stock but not scanned are added as not scanned.')) return false; this.querySelector('button').disabled = true;">
                @csrf
                <button class="sv-btn pri" @disabled($lines->where('kind', '!=', 'missing')->isEmpty())><i class="mdi mdi-check-all"></i> Complete count</button>
              </form>
            @else
              <form method="post" action="{{ route('warehouse-adjust-stock-tacke.store') }}" id="adjustForm"
                    onsubmit="if (!confirm('Adjust stock for {{ $st->invoice_no }}? {{ $cnt('diff') + $cnt('unknown') }} line(s) with a difference and {{ $cnt('missing') }} not scanned (written off). This cannot be undone here.')) return false; this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Adjusting…';">
                @csrf
                <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="stockTakeId" value="{{ $st->id }}">
                <button class="sv-btn ok"><i class="mdi mdi-scale-balance"></i> Adjust stock</button>
              </form>
              <form method="post" action="{{ route('warehouse-stock-tacke.reopen', $st->id) }}" onsubmit="return confirm('Back to counting? More scans can be added; Complete again afterwards.');">
                @csrf
                <button class="sv-btn"><i class="mdi mdi-barcode-scan"></i> Back to counting</button>
              </form>
            @endif
            <form method="post" action="{{ route('warehouse-stock-tacke.cancel', $st->id) }}" style="margin-left:auto"
                  onsubmit="if (!confirm('Cancel {{ $st->invoice_no }}? It cannot be completed or adjusted afterwards.')) return false; this.querySelector('button').disabled = true;">
              @csrf
              <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
              <button class="sv-btn del"><i class="mdi mdi-close-circle-outline"></i> Cancel stock take</button>
            </form>
          </div>
        @endif
      </div>

      @if($recentScans->count())
        <div class="mz-card" style="overflow:hidden; margin-top:10px">
          <details class="sv-scans">
            <summary>Scan log ({{ number_format((int) $scanTotals->scans) }}{{ $scanTotals->scans > $recentScans->count() ? ', latest ' . $recentScans->count() . ' shown' : '' }})</summary>
            <div class="mz-scroll">
              <table class="mz-tbl">
                <thead><tr><th>When</th><th>Product</th><th>Unit</th><th>Batch</th><th>Expiry</th><th>Production date</th><th class="n">Qty</th><th>By</th></tr></thead>
                <tbody>
                  @foreach($recentScans as $s)
                    <tr>
                      <td>{{ \Carbon\Carbon::parse($s->created_at)->format('d M H:i:s') }}</td>
                      <td class="wrap">{{ $s->product ?? ('#' . $s->product_id) }}</td>
                      <td>{{ $unitNames[$s->unit_id] ?? '' }}</td>
                      <td>{{ $s->batch_no ?: '–' }}</td>
                      <td>{{ $s->expiry_date ? sys_date($s->expiry_date) : '–' }}</td>
                      <td>{{ $s->production_date ? sys_date($s->production_date) : '–' }}</td>
                      <td class="n">{{ $q($s->qty) }}</td>
                      <td>{{ $s->user ?? '–' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </details>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('#svTable tbody tr[data-k]')), k = '';
  function apply() {
    var q = document.getElementById('svSearch').value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = (!k || r.dataset.k === k) && (!q || r.dataset.text.indexOf(q) !== -1); r.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('svNone').style.display = (rows.length && !n) ? '' : 'none';
  }
  document.getElementById('svSearch').addEventListener('input', apply);
  document.querySelectorAll('.sv-chip').forEach(function (c) {
    c.addEventListener('click', function () { k = c.dataset.k; document.querySelectorAll('.sv-chip').forEach(function (x) { x.classList.toggle('on', x === c); }); apply(); });
  });
})();
</script>
@endsection
