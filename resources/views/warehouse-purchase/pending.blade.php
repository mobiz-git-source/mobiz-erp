@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $rows = collect($purchase);
    $oldest = $rows->min('in_date');
@endphp
<style>
  .pp-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .pp-q { position:relative; flex:1 1 280px; max-width:420px; }
  .pp-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); }
  .pp-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .pp-q input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .pp-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .pp-tbl .no a { color:var(--ink); font-weight:700; } .pp-tbl .no a:hover { color:var(--accent); }
  .pp-old { color:var(--amber); font-weight:600; }
  .pp-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .pp-act .ok { background:var(--good-soft); border-color:#bfe6d3; color:var(--good) !important; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Purchases to confirm</h1>
          <p>Active invoices · confirming posts the stock and the GL</p>
        </div>
        <div class="mz-right">
          <a href="{{ url('warehouse-purchase/list') }}" class="mz-hb"><i class="mdi mdi-format-list-bulleted"></i> All purchases</a>
          <a href="{{ route('warehouse-purchase.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New purchase</a>
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      @if($rows->count())
        <div class="mz-kpis">
          <div class="mz-kpi amber"><span>Waiting</span><b>{{ $rows->count() }}</b><small>invoice{{ $rows->count() === 1 ? '' : 's' }}</small></div>
          <div class="mz-kpi"><span>Value</span><b>{{ $m($rows->sum('grand_total')) }}</b><small>{{ $m($rows->sum('total_tax')) }} VAT</small></div>
          <div class="mz-kpi"><span>Oldest</span><b>{{ $oldest ? sys_date($oldest) : '—' }}</b><small>{{ $oldest ? \Carbon\Carbon::parse($oldest)->diffForHumans() : '' }}</small></div>
        </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <div class="pp-bar">
          <div class="pp-q"><i class="mdi mdi-magnify"></i><input type="text" id="ppQ" placeholder="Search no, ref, supplier, narration or amount…" autocomplete="off"></div>
          <span class="pp-cnt"><b id="ppShown">{{ $rows->count() }}</b> of {{ $rows->count() }}</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl pp-tbl" id="ppTable">
            <thead>
              <tr><th>Date</th><th>Purchase no</th><th>Supplier</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Grand total</th><th></th></tr>
            </thead>
            <tbody>
              @forelse($rows as $p)
                @php
                    $sup = collect($p->supplier)->pluck('name')->implode(', ');
                    $age = $p->in_date ? \Carbon\Carbon::parse($p->in_date)->c2DiffInDays(now()) : 0;
                    $text = strtolower(implode(' ', [$p->invoice_no, $p->ref_no, $sup, $p->narration, sys_date($p->in_date)]));
                    $nums = implode(' ', array_map(fn ($v) => number_format((float) $v, $dec, '.', ''), [$p->total, $p->total_tax, $p->grand_total]));
                @endphp
                <tr data-text="{{ $text }}" data-nums="{{ $nums }}" data-t="{{ (float) $p->total }}" data-v="{{ (float) $p->total_tax }}" data-g="{{ (float) $p->grand_total }}">
                  <td><span class="{{ $age > 7 ? 'pp-old' : '' }}" title="{{ $age }} day(s) old">{{ sys_date($p->in_date) }}</span></td>
                  <td class="no"><a href="{{ url('warehouse-purchase.view-confirm', $p->id) }}">{{ $p->invoice_no }}</a>@if($p->ref_no)<span class="mz-note">Ref {{ $p->ref_no }}</span>@endif</td>
                  <td class="wrap">{{ $sup ?: 'N/A' }}@if($p->narration)<span class="mz-note">{{ $p->narration }}</span>@endif</td>
                  <td class="n">{{ $m($p->total) }}</td>
                  <td class="n">{{ $m($p->total_tax) }}</td>
                  <td class="n"><b>{{ $m($p->grand_total) }}</b></td>
                  <td><span class="pp-act">
                    <a class="mz-btn ok" href="{{ url('warehouse-purchase.view-confirm', $p->id) }}"><i class="mdi mdi-check"></i> View &amp; confirm</a>
                    <a class="mz-btn" href="{{ url('warehouse-purchase.edit', $p->id) }}">Edit</a>
                  </span></td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">Nothing waiting for confirmation.</td></tr>
              @endforelse
              <tr id="ppNone" style="display:none"><td colspan="7" class="mz-empty">No invoice matches the search.</td></tr>
            </tbody>
            @if($rows->count())
              <tfoot><tr><td colspan="3">Total</td><td class="n" id="ppT"></td><td class="n" id="ppV"></td><td class="n" id="ppG"></td><td></td></tr></tfoot>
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
  var DEC = {{ $dec }};
  var rows = Array.prototype.slice.call(document.querySelectorAll('#ppTable tbody tr[data-text]'));
  var fmt = function (v) { return v.toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  function apply() {
    var q = document.getElementById('ppQ').value.trim().toLowerCase(), n = q.replace(/[,\s]/g, ''), isNum = /^-?\d*\.?\d+$/.test(n);
    var shown = 0, t = 0, v = 0, g = 0;
    rows.forEach(function (r) {
      var ok = !q || r.dataset.text.indexOf(q) !== -1 || (isNum && r.dataset.nums.indexOf(n) !== -1);
      r.style.display = ok ? '' : 'none';
      if (ok) { shown++; t += +r.dataset.t; v += +r.dataset.v; g += +r.dataset.g; }
    });
    document.getElementById('ppShown').textContent = shown;
    var none = document.getElementById('ppNone'); if (none) none.style.display = rows.length && !shown ? '' : 'none';
    if (document.getElementById('ppT')) { document.getElementById('ppT').textContent = fmt(t); document.getElementById('ppV').textContent = fmt(v); document.getElementById('ppG').textContent = fmt(g); }
  }
  document.getElementById('ppQ').addEventListener('input', apply);
  apply();
})();
</script>
@endsection
