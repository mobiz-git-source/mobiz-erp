@extends('layouts.layout')
@section('content')
{{-- (2026-12-04) Pick Lists (was "PickList Report", picklist-report): the pick lists of a period, with "New pick list"
     (sales orders to pick) on the same page, so one menu item covers both. Same data and actions as before. --}}
@include('partials.mz-style')
@php
    $from = request('from_date', date('Y-m-d'));
    $to = request('to_date', date('Y-m-d'));
    $uid = (int) request('user_id');
    $st = function ($s) {
        if ((string) $s === '0') return ['Cancelled', 'cancel'];
        if ((int) $s === 1) return ['Active', 'act'];
        return ['Confirmed', 'ok'];
    };
    $counts = ['act' => 0, 'ok' => 0, 'cancel' => 0];
    foreach ($results as $r) { $counts[$st($r->line_max_status)[1]]++; }
@endphp
<style>
  .pl-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 800px) { .pl-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .pl-kpis .mz-kpi.act b { color:var(--mz-info); } .pl-kpis .mz-kpi.ok b { color:var(--good); } .pl-kpis .mz-kpi.cancel b { color:var(--bad); }
  .pl-bar { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:10px; padding:12px 14px; border-bottom:1px solid var(--line); }
  .pl-filters { display:flex; flex-wrap:wrap; align-items:flex-end; gap:8px; margin:0; }
  .pl-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pl-f select, .pl-f input { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; min-width:150px; }
  .pl-f select:focus, .pl-f input:focus { outline:none; border-color:var(--mz-focus-border); box-shadow:var(--mz-focus-ring); }
  .pl-bar .mz-btn { height:32px; padding:0 12px; font-size:.78rem; }
  .pl-tbl .no a { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .pl-tbl .no a:hover { text-decoration:underline; }
  .pl-tbl td.dt { white-space:nowrap; }
  .pl-tbl .ref { color:#475569; font-size:.78rem; }
  .pill.act { background:var(--mz-info-soft); color:var(--mz-info); }
  .pl-foot { padding:9px 14px; font-size:.76rem; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Pick Lists</h1>
          <p>Pick lists made from sales orders &middot; start a new one from the orders waiting to be picked</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('sales-backorders') }}"><i class="mdi mdi-clipboard-alert-outline"></i> Backorders</a>
          <a class="mz-hb solid" href="{{ url('sales-order-pending') }}"><i class="mdi mdi-plus"></i> New pick list</a>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <div class="pl-kpis">
        <div class="mz-kpi"><span>Pick lists</span><b>{{ $results->count() }}</b><small>{{ $from === $to ? sys_date($from) : sys_date($from) . ' – ' . sys_date($to) }}</small></div>
        <div class="mz-kpi act"><span>Active</span><b>{{ $counts['act'] }}</b><small>being picked / delivered</small></div>
        <div class="mz-kpi ok"><span>Confirmed</span><b>{{ $counts['ok'] }}</b><small>moved on</small></div>
        <div class="mz-kpi cancel"><span>Cancelled</span><b>{{ $counts['cancel'] }}</b><small>&nbsp;</small></div>
      </div>

      <div class="mz-card">
        <div class="pl-bar">
          <form class="pl-filters" action="{{ url('picklists') }}" method="get">
            <div class="pl-f"><label>User</label>
              <select name="user_id">
                <option value="0">All users</option>
                @foreach($user as $use)
                  <option value="{{ $use->id }}" @selected($uid === (int) $use->id)>{{ $use->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="pl-f"><label>From</label><input type="date" name="from_date" value="{{ $from }}"></div>
            <div class="pl-f"><label>To</label><input type="date" name="to_date" value="{{ $to }}"></div>
            <button type="submit" class="mz-btn pri"><i class="mdi mdi-magnify"></i> Show</button>
          </form>
          <input type="search" class="mz-search" id="plQ" placeholder="Search pick list, customer, SO…" autocomplete="off">
        </div>

        <div class="mz-scroll">
          <table class="mz-tbl pl-tbl">
            <thead>
              <tr><th style="white-space:nowrap">Pick list</th><th>Date</th><th>User</th><th>Customers</th><th>Sales orders</th><th>Status</th><th></th></tr>
            </thead>
            <tbody id="plBody">
              @forelse($results as $res)
                @php [$label, $cls] = $st($res->line_max_status); @endphp
                <tr>
                  <td class="no"><a href="{{ url('picklist/' . $res->id . '/view') }}">{{ $res->invoice_no }}</a></td>
                  <td class="dt">{{ sys_date($res->in_date) }}@if($res->in_time)<span class="mz-note">{{ substr($res->in_time, 0, 5) }}</span>@endif</td>
                  <td>{{ $res->user->pluck('name')->implode(', ') }}</td>
                  <td>{{ $res->line_customers }}</td>
                  <td class="ref">{{ str_replace(',', ', ', (string) $res->sa_reference) }}</td>
                  <td><span class="pill {{ $cls }}">{{ $label }}</span></td>
                  <td class="n">
                    <span class="mz-act">
                      <a class="mz-btn" href="{{ url('picklist/' . $res->id . '/view') }}">View</a>
                      <a class="mz-btn" href="{{ url('picklist/' . $res->id . '/print') }}" target="_blank" rel="noopener"><i class="mdi mdi-printer-outline"></i> Print</a>
                      @if($cls !== 'cancel')
                        <a class="mz-btn warn pl-cancel" href="{{ url('picklist/cancel/' . $res->id) }}" data-no="{{ $res->invoice_no }}">Cancel</a>
                      @endif
                    </span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">No pick lists for this period. <a href="{{ url('sales-order-pending') }}">Make a new pick list</a></td></tr>
              @endforelse
              <tr id="plNone" style="display:none"><td colspan="7" class="mz-empty">No pick list matches the search.</td></tr>
            </tbody>
          </table>
        </div>
        @if($results->count())<div class="pl-foot" id="plFoot">{{ $results->count() }} pick list{{ $results->count() === 1 ? '' : 's' }}</div>@endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var q = document.getElementById('plQ'), body = document.getElementById('plBody'), none = document.getElementById('plNone'), foot = document.getElementById('plFoot');
  var rows = Array.prototype.slice.call(body.querySelectorAll('tr')).filter(function (r) { return r !== none && !r.querySelector('.mz-empty'); });
  q.addEventListener('input', function () {
    var v = this.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var on = !v || r.textContent.toLowerCase().indexOf(v) >= 0; r.style.display = on ? '' : 'none'; if (on) n++; });
    none.style.display = rows.length && !n ? '' : 'none';
    if (foot) foot.textContent = (v ? n + ' of ' + rows.length : rows.length) + ' pick list' + (rows.length === 1 ? '' : 's');
  });
  body.addEventListener('click', function (e) {
    var a = e.target.closest('.pl-cancel');
    if (a && !confirm('Cancel pick list ' + a.dataset.no + '?')) e.preventDefault();
  });
})();
</script>
@endsection
