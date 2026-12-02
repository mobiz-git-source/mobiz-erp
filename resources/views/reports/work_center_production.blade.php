@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('reports._wc_filters_style')
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $r3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3);
  $div = fn ($a, $b) => $b > 0 ? $a / $b : null;
  $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
  $period = $from === $to ? sys_date($from) : sys_date($from) . ' – ' . sys_date($to);
  $cols = $hasProdCost ? 12 : 11;
@endphp
<style>
  .wp-center { margin-bottom:10px; overflow:hidden; }
  .wp-center > .mz-card-h h3 { font-size:1rem; }
  .pill { display:inline-block; padding:1px 8px; border-radius:999px; font-size:.68rem; font-weight:600; }
  .pill.ok { background:var(--good-soft); color:var(--good); } .pill.pend { background:var(--amber-soft); color:var(--amber); }
  .wp-sign { display:none; } /* signature lines: print only */
  .wp-sign div { border-top:1px solid #333; padding-top:6px; font-size:.82rem; text-align:center; }
  .wp-sign em { display:block; font-style:normal; font-size:.74rem; color:#555; }
  .wp-sign small { display:block; color:#666; margin-top:14px; text-align:left; }
  .wp-print-head { display:none; }
  .wp-strip { display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:1px; background:var(--line); border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
  .wp-strip > div { background:#fff; padding:7px 14px; }
  .wp-strip span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .wp-strip b { font-size:1rem; } .wp-strip small { display:block; color:var(--muted); font-size:.72rem; }
  .wp-strip .good b { color:var(--good); }
  .wp-emps { padding:7px 14px; font-size:.74rem; color:#4b5563; border-bottom:1px solid var(--line); line-height:1.45; }
  .wc-f .chk { display:flex; align-items:center; gap:6px; height:34px; font-size:.8rem; }
  @media print {
    @page { size:A4 landscape; margin:10mm; }
    .sidebar, .navbar, nav, footer, .wp-noprint, .mz-hero, .mz-alert { display:none !important; }
    .main-panel.mz-panel { width:100% !important; } .mz-panel > .content-wrapper { background:#fff !important; padding:0 !important; }
    .mz-card { border:1px solid #bbb; box-shadow:none; border-radius:4px; }
    .mz-scroll { overflow:visible !important; }
    .mz-tbl { font-size:9pt; } .mz-tbl td, .mz-tbl th { padding:3px 5px !important; }
    .wp-center { break-inside:auto; } tr { break-inside:avoid; }
    .wp-report { break-after:page; page-break-after:always; }
    .wp-report:last-of-type { break-after:auto; page-break-after:auto; }
    .wp-print-head { display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #333; padding-bottom:6px; margin-bottom:8px; }
    .wp-print-head img { max-height:55px; }
    .wp-print-head h2 { margin:0; font-size:15pt; } .wp-print-head p { margin:0; font-size:9pt; }
    .wp-sign { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:40px; margin:46px 4px 10px; break-inside:avoid; }
    .wp-strip > div { padding:4px 8px; }
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Work center production</h1>
          <p>Every production of the day by work center and shift, with labour present and each batch's share of it. The productivity report is the summary of this.</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('reports.productivity', ['from' => $from, 'to' => $to, 'work_center_id' => $wcId, 'shift_type' => $shiftType]) }}" class="mz-hb"><i class="mdi mdi-chart-line"></i> Productivity summary</a>
          <a href="#" class="mz-hb solid" onclick="window.print();return false"><i class="mdi mdi-printer"></i> Print</a>
          @include('partials.back-link', ['url' => url()->previous()])
        </div>
      </div>

      <form method="GET" action="{{ route('reports.work-center-production') }}" class="mz-card wc-f wp-noprint" style="margin-bottom:10px">
        <div><label>Date</label><input type="date" class="fc" name="from" value="{{ $from }}" required></div>
        <div><label>To (optional)</label><input type="date" class="fc" name="to" value="{{ $to !== $from ? $to : '' }}"></div>
        <div><label>Work center</label>
          <select name="work_center_id" class="fc"><option value="">All work centers</option>
            @foreach($workCenters as $wc)<option value="{{ $wc->id }}" {{ (string) $wcId === (string) $wc->id ? 'selected' : '' }}>{{ $wc->name }}</option>@endforeach
          </select></div>
        <div><label>Shift</label>
          <select name="shift_type" class="fc"><option value="">All shifts</option>
            @foreach($shiftTypes as $t)<option value="{{ $t }}" {{ (string) $shiftType === (string) $t ? 'selected' : '' }}>{{ ucfirst(strtolower($t)) }}</option>@endforeach
          </select></div>
        <div><label>Area</label>
          <select name="shift_id" class="fc"><option value="">All areas</option>
            @foreach($shiftList as $sh)<option value="{{ $sh->id }}" {{ (string) $shiftId === (string) $sh->id ? 'selected' : '' }}>{{ $sh->name }}</option>@endforeach
          </select></div>
        <div><label>Signatures (print; "Title: Role", comma separated)</label><input type="text" class="fc" name="sign_labels" value="{{ implode(', ', $signLabels) }}" style="min-width:300px"></div>
        <div class="act"><button class="mz-btn pri" type="submit"><i class="mdi mdi-magnify"></i> Show</button></div>
      </form>

      @if($tooLong)<div class="mz-alert info" style="margin-bottom:10px">The range is limited to 31 days; showing {{ $period }}.</div>@endif

      @php
        // one report per work center + shift (production area) + date
        $reports = [];
        foreach ($centers as $c) {
          foreach ($c['sections'] as $sec) { $reports[] = $sec + ['center' => $c['name']]; }
        }
        $docTitle = 'Work Center Production - ' . (count($reports) === 1 ? $reports[0]['center'] . ' ' . $reports[0]['shift'] . ' - '
            : ($wcId ? ($workCenters->firstWhere('id', $wcId)->name ?? '') . ' - ' : '')) . str_replace(' – ', ' to ', $period);
      @endphp

      @if(count($reports) > 1)
        <div class="mz-kpis wp-noprint">
          <div class="mz-kpi"><span>Period</span><b style="font-size:.95rem">{{ $period }}</b><small>{{ count($reports) }} reports · {{ $grand['batches'] }} batches</small></div>
          <div class="mz-kpi"><span>Output</span><b>{{ number_format($grand['kg'], 3) }} KG</b></div>
          <div class="mz-kpi"><span>Labour</span><b>{{ rtrim(rtrim(number_format((float) $grand['labour'], 2), '0'), '.') }}</b><small>{{ number_format($grand['hours'], 2) }} hours</small></div>
          <div class="mz-kpi"><span>Labour cost</span><b>{{ $m($grand['cost']) }}</b><small>{{ $r3($div($grand['cost'], $grand['hours'])) }} / hour</small></div>
          <div class="mz-kpi good"><span>Labour cost / KG</span><b>{{ $r3($div($grand['cost'], $grand['kg'])) }}</b></div>
          @if($hasProdCost)<div class="mz-kpi"><span>Production cost</span><b>{{ $m($grand['production_cost']) }}</b><small>{{ $r3($div($grand['production_cost'], $grand['kg'])) }} / KG</small></div>@endif
        </div>
      @endif

      @forelse($reports as $s)
        @php $bcnt = $s['batches']->count(); @endphp
        <section class="wp-report">
          <div class="wp-print-head">
            <div>
              <h2>Work Center Production Report</h2>
              <p><b>{{ $s['center'] }} · {{ $s['shift'] }}</b> · {{ sys_date($s['date']) }}</p>
            </div>
            <div style="text-align:right">
              @if(!empty($store->logo))<img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="">@endif
              <p><b>{{ $store->name ?? '' }}</b></p>
            </div>
          </div>

          <div class="mz-card wp-center">
            <div class="mz-card-h">
              <h3>{{ $s['center'] }} · {{ $s['shift'] }} <span class="wc-muted" style="font-weight:400;font-size:.8rem">{{ sys_date($s['date']) }}</span></h3>
              <small class="wp-noprint">{{ $bcnt }} {{ $bcnt === 1 ? 'batch' : 'batches' }}</small>
            </div>
            <div class="wp-strip">
              <div><span>Output</span><b>{{ number_format($s['kg'], 3) }} KG</b></div>
              <div><span>Labour</span><b>{{ rtrim(rtrim(number_format((float) $s['labour'], 2), '0'), '.') }}</b><small>{{ number_format($s['hours'], 2) }} hours</small></div>
              <div><span>Labour cost</span><b>{{ $m($s['cost']) }}</b><small>{{ $r3($div($s['cost'], $s['hours'])) }} / hour</small></div>
              <div class="good"><span>Labour cost / KG</span><b>{{ $r3($div($s['cost'], $s['kg'])) }}</b></div>
              @if($hasProdCost)<div><span>Production cost</span><b>{{ $m($s['qty_cost']) }}</b><small>{{ $r3($div($s['qty_cost'], $s['kg'])) }} / KG</small></div>@endif
            </div>
            @if($s['labour'])<div class="wp-emps"><b>Labour present:</b> {{ implode(', ', $s['employees']) }}</div>@endif
            <div class="mz-scroll">
              <table class="mz-tbl">
                <thead><tr>
                  <th>Production</th><th>Batch no</th><th>Product</th><th class="n">Qty</th><th>Unit</th><th class="n">Qty (KG)</th><th>Status</th>
                  <th class="n">Share</th><th class="n">Labour hours</th><th class="n">Labour cost</th><th class="n">Labour / KG</th>
                  @if($hasProdCost)<th class="n">Production cost</th>@endif
                </tr></thead>
                <tbody>
                @forelse($s['batches'] as $b)
                  @php $st = (int) ($b->status ?? 0); @endphp
                  <tr>
                    <td><b>{{ $b->invoice_no ?? '#' . $b->id }}</b>@if($b->label_date !== $b->d)<div class="wc-muted" style="font-size:.7rem" title="Label / stock date (packing)">label {{ sys_date($b->label_date) }}</div>@endif</td>
                    <td>{{ $b->batch_no }}</td>
                    <td class="wrap">{{ $b->product_name }}</td>
                    <td class="n">{{ $q($b->qty) }}</td>
                    <td>{{ $b->unit_name }}</td>
                    <td class="n">{{ $b->kg === null ? '–' : number_format($b->kg, 3) }}</td>
                    <td>@if(isset($b->status))<span class="pill {{ $st === 2 ? 'ok' : 'pend' }}">{{ $st === 2 ? 'Confirmed' : 'Pending' }}</span>@endif</td>
                    <td class="n" title="by {{ $b->share_basis }}">{{ number_format($b->share * 100, 1) }}%</td>
                    <td class="n">{{ number_format($b->labour_hours, 2) }}</td>
                    <td class="n cost">{{ $m($b->labour_cost) }}</td>
                    <td class="n">{{ $b->kg ? $r3($b->labour_cost / $b->kg) : '–' }}</td>
                    @if($hasProdCost)<td class="n">{{ isset($b->production_cost) && (float) $b->production_cost ? $m($b->production_cost) : '–' }}</td>@endif
                  </tr>
                @empty
                  <tr><td colspan="{{ $cols }}" class="wc-muted">No production — labour present only.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr>
                  <td colspan="5">Total</td>
                  <td class="n">{{ number_format($s['kg'], 3) }}</td><td></td><td></td>
                  <td class="n">{{ number_format($s['hours'], 2) }}</td>
                  <td class="n">{{ $m($s['cost']) }}</td>
                  <td class="n">{{ $r3($div($s['cost'], $s['kg'])) }}</td>
                  @if($hasProdCost)<td class="n">{{ $m($s['qty_cost']) }}</td>@endif
                </tr></tfoot>
              </table>
            </div>
          </div>

          <div class="wp-sign">
            @foreach($signLabels as $l)@php [$st, $sr] = array_pad(array_map('trim', explode(':', $l, 2)), 2, ''); @endphp<div>{{ $st }}@if($sr !== '')<em>{{ $sr }}</em>@endif<small>Name:</small><small>Date:</small></div>@endforeach
          </div>
        </section>
      @empty
        <div class="mz-card mz-empty" style="padding:30px;text-align:center">No production or labour for {{ $period }} with these filters.</div>
      @endforelse
    </div>
  </div>
</div>
<script>
  // the browser names the saved PDF after the page title
  document.title = @json($docTitle);
</script>
@endsection
