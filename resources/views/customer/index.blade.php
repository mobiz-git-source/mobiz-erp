@extends('layouts.layout')
@section('content')
@php
  $store = \App\Models\Store::find(Auth::user()->store_id);
  $counts = $counts ?? collect();
  $dec = (int) ($decimals ?? 2);
  $chips = ['' => ['All', $counts->sum()], 'CREDIT' => ['Credit', $counts['CREDIT'] ?? 0], 'CASH' => ['Cash', $counts['CASH'] ?? 0], 'BILLTOBILL' => ['Bill to bill', $counts['BILLTOBILL'] ?? 0]];
@endphp
@include('partials.mz-style')
<style>
  .cu-chips { display:flex; gap:8px; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--line); align-items:center; }
  .cu-chip { border:1px solid var(--line); background:#fff; border-radius:999px; padding:6px 14px; font-size:.78rem; font-weight:800; color:var(--muted); cursor:pointer; }
  .cu-chip b { font-weight:800; margin-left:4px; opacity:.75; font-variant-numeric:tabular-nums; }
  .cu-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .cu-chips .r { margin-left:auto; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
  .cu-chips input { height:36px; width:280px; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.84rem; }
  .cu-chips select { height:36px; max-width:240px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .cu-grps { display:flex; flex-wrap:wrap; gap:3px; min-width:150px; max-width:200px; white-space:normal; }
  .cu-grp { display:inline-block; max-width:190px; overflow:hidden; text-overflow:ellipsis; vertical-align:top; margin:1px 0; padding:2px 8px; border-radius:999px; background:#eef2ff; color:#4338ca; font-size:.72rem; font-weight:700; white-space:nowrap; }
  .cu-grp.more { background:#f3f4f6; color:#4b5563; cursor:help; }
  .cu-chips input:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  #value-table { width:100% !important; border-collapse:separate; border-spacing:0; font-size:.82rem; margin:0 !important; }
  #value-table thead th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px; border-bottom:1px solid var(--line) !important; border-top:0 !important; white-space:nowrap; }
  #value-table tbody td { padding:9px 10px; border-top:0; border-bottom:1px solid #f1f3f8; vertical-align:top; }
  #value-table tbody tr:hover td { background:#fafbff; }
  #value-table td.n, #value-table th.n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  #value-table .nm { font-weight:800; color:inherit; text-decoration:none; }
  #value-table .nm:hover { color:var(--accent); }
  #value-table .sub { display:block; font-size:.72rem; color:var(--muted); white-space:normal; word-break:break-word; }
  #value-table .nm { display:block; max-width:300px; white-space:normal; font-size:.84rem; line-height:1.3; }
  /* (2026-11-22) same size for every name: stop phone browsers (Safari / Chrome) enlarging some rows' text on their own */
  #value-table, #value-table * { -webkit-text-size-adjust:100%; text-size-adjust:100%; }
  #value-table td:nth-child(2) { min-width:220px; max-width:320px; white-space:normal; }
  #value-table .addr { min-width:0; max-width:300px; white-space:normal; word-break:break-word; }
  .cu-pill { display:inline-block; padding:2px 10px; border-radius:999px; font-size:.68rem; font-weight:800; white-space:nowrap; }
  .cu-pill.cu-credit { background:#eef2ff; color:#4338ca; } .cu-pill.cu-cash { background:#ecfdf5; color:#047857; } .cu-pill.cu-b2b { background:#fffbeb; color:#b45309; } .cu-pill.cu-none { background:#f3f4f6; color:#6b7280; }
  .cu-act { width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; color:#475569; background:#fff; text-decoration:none; padding:0; vertical-align:middle; cursor:pointer; }
  .cu-act:hover { border-color:var(--accent); color:var(--accent); text-decoration:none; }
  .cu-act.del:hover { border-color:#dc2626; color:#dc2626; }
  #value-table td:last-child { white-space:nowrap; }
  .cu-wrap .dataTables_wrapper .dataTables_filter { display:none; }
  .cu-wrap .dataTables_wrapper .dataTables_length, .cu-wrap .dataTables_wrapper .dataTables_info, .cu-wrap .dataTables_wrapper .dataTables_paginate { padding:10px 16px; font-size:.8rem; color:var(--muted); }
  .cu-wrap .dataTables_wrapper .dataTables_processing { background:#fff; border:1px solid var(--line); border-radius:10px; box-shadow:0 6px 18px rgba(15,23,42,.08); font-weight:700; }
  .cu-wrap .dataTables_wrapper .paginate_button.current, .cu-wrap .dataTables_wrapper .page-item.active .page-link { background:var(--accent) !important; border-color:var(--accent) !important; color:#fff !important; }
  .mz-hb .badge-n { display:inline-block; min-width:18px; padding:0 6px; margin-left:4px; border-radius:999px; background:#fbbf24; color:#111827; font-size:.68rem; font-weight:800; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Customers</h1><p>Bill type, credit terms, route, sales executive and accounts</p></div>
        <div class="mz-right">
          @if(Route::has('customer.credit.approvals'))
            <a class="mz-hb" href="{{ route('customer.credit.approvals') }}"><i class="mdi mdi-shield-check-outline"></i> Credit approvals @if(($pendingCredit ?? 0) > 0)<span class="badge-n">{{ $pendingCredit }}</span>@endif</a>
          @endif
          <a class="mz-hb" id="cuExport" href="{{ route('customer.export.filtered') }}" title="Excel of the customers as filtered below"><i class="mdi mdi-file-excel-outline"></i> Export</a>
          <a class="mz-hb solid" href="{{ route('customer.create') }}"><i class="mdi mdi-plus"></i> New customer</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card cu-wrap" style="overflow:hidden">
        <div class="cu-chips">
          @foreach($chips as $k => [$lbl, $n])
            <button type="button" class="cu-chip {{ $k === '' ? 'on' : '' }}" data-t="{{ $k }}">{{ $lbl }}<b>{{ number_format($n) }}</b></button>
          @endforeach
          <div class="r">
            {{-- (2026-11-17) which customers are in a group --}}
            <select id="cuGrp" title="Customer group">
              <option value="">All groups</option>
              <option value="none">Not in any group</option>
              @foreach($groups ?? [] as $g)
                <option value="{{ $g->id }}">{{ $g->name }} ({{ number_format($g->customers_count) }})</option>
              @endforeach
            </select>
            {{-- (2026-11-26) sales executive: the customer's own, or the one its route is assigned to --}}
            <select id="cuSm" title="Sales executive">
              <option value="">All sales executives</option>
              <option value="none">No sales executive</option>
              @foreach($salesmen ?? [] as $u)
                <option value="{{ $u->id }}">{{ $u->name }}</option>
              @endforeach
            </select>
            <input type="search" id="cuQ" placeholder="Search name, contact, email, {{ $store->vat_label ?? 'TRN' }}…"></div>
        </div>
        <div class="table-responsive">
          <table class="table" id="value-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Name / address</th>
                <th>Bill type</th>
                <th>Contact</th>
                <th>Country / province</th>
                <th>{{ $store->vat_label ?? 'TRN' }}</th>
                <th>{{ $routeApplicable == 'Yes' ? 'Route' : 'Sales executive' }}</th>
                <th class="n">Credit limit</th>
                <th class="n">Credit days</th>
                <th>Price group</th>
                <th>Group</th>
                <th></th>
                <th>Address</th><th>Email</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
$(document).ready(function () {
  $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
  var DEC = {{ $dec }}, terms = '';
  // (2026-11-17) some names are saved with HTML codes in them ("Arm&#039;s"); turn the codes back into the
  // real characters first (a textarea decodes without running anything), then escape once for display
  var unq = function (s) {
    s = s == null ? '' : String(s);
    for (var i = 0; i < 3 && /&(#\d+|#x[0-9a-f]+|[a-z]+);/i.test(s); i++) { var t = document.createElement('textarea'); t.innerHTML = s; s = t.value; }
    return s;
  };
  var esc = function (s) { return $('<div>').text(unq(s)).html(); };
  var editUrl = {!! json_encode(url('customer')) !!};
  var pill = { CREDIT: ['Credit', 'cu-credit'], CASH: ['Cash', 'cu-cash'], BILLTOBILL: ['Bill to bill', 'cu-b2b'] };

  var table = $('#value-table').DataTable({
    processing: true,
    serverSide: true,
    dom: 'rtlip',
    pageLength: 25,
    ajax: {
      url: {!! json_encode(route('customer.datatables')) !!},
      type: 'GET',
      data: function (d) { d.terms = terms; d.group = $('#cuGrp').val() || ''; d.salesman = $('#cuSm').val() || ''; },
      error: function (xhr) {
        var msg = 'Could not load the customers (HTTP ' + xhr.status + ').';
        try { var j = JSON.parse(xhr.responseText); if (j.error) msg = j.error; } catch (e) {}
        $('#value-table tbody').html('<tr><td colspan="12" style="color:#b91c1c;font-weight:700;text-align:center">' + esc(msg) + '</td></tr>');
      }
    },
    columns: [
      { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
      { data: 'name', name: 'name', render: function (v, t, r) {
          return '<a class="nm" href="' + editUrl + '/' + r.id + '/edit">' + esc(v) + '</a>'
            + (r.address ? '<span class="sub addr">' + esc(r.address) + '</span>' : '')
            + (r.email ? '<span class="sub">' + esc(r.email) + '</span>' : '');
        } },
      { data: 'payment_terms', name: 'payment_terms', render: function (v) {
          var p = pill[String(v || '').toUpperCase()] || [v || 'Not set', 'cu-none'];
          return '<span class="cu-pill ' + p[1] + '">' + esc(p[0]) + '</span>';
        } },
      { data: 'contact_number', name: 'contact_number', render: function (v) { return esc(v); } },
      { data: 'country_name', name: 'country_name', orderable: false, searchable: false, render: function (v, t, r) {
          return esc(v) + (r.province_name ? '<span class="sub">' + esc(r.province_name) + '</span>' : '');
        } },
      { data: 'trn', name: 'trn', render: function (v) { return esc(v); } },
      { data: 'route_salesman', name: 'route_salesman', orderable: false, searchable: false, render: function (v) { return esc(v); } },
      { data: 'credit_limit', name: 'credit_limit', className: 'n', render: function (v, t, r) {
          if (String(r.payment_terms || '').toUpperCase() !== 'CREDIT' || !(+v)) return '<span style="color:#cbd5e1">–</span>';
          return Number(v).toLocaleString('en-US', { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
        } },
      { data: 'credit_days', name: 'credit_days', className: 'n', searchable: false, render: function (v, t, r) {
          var n = parseInt(v, 10);
          if (String(r.payment_terms || '').toUpperCase() !== 'CREDIT' || !n) return '<span style="color:#cbd5e1">–</span>';
          var m = Math.floor(n / 30), d = n % 30;
          var sub = (m ? m + ' mo' : '') + (m && d ? ' + ' : '') + (d ? d + ' d' : '');
          return n + '<span class="sub">' + sub + '</span>';
        } },
      { data: 'price_group_name', name: 'price_group_name', orderable: false, searchable: false, render: function (v) { return esc(v); } },
      { data: 'group_names', name: 'group_names', orderable: false, searchable: false, render: function (v) {
          if (!v || !v.length) return '<span style="color:#cbd5e1">–</span>';
          // (2026-11-17) at most 2 tags, the rest as "+N" (all names on hover) so the column keeps its width
          var tags = v.slice(0, 2).map(function (n) { return '<span class="cu-grp" title="' + esc(n) + '">' + esc(n) + '</span>'; }).join(' ');
          if (v.length > 2) tags += ' <span class="cu-grp more" title="' + esc(v.join(', ')) + '">+' + (v.length - 2) + '</span>';
          return '<div class="cu-grps">' + tags + '</div>';
        } },
      // (2026-11-17) Receivable GL taken off the list to make room (it is on the customer's edit page)
      { data: 'action', name: 'action', orderable: false, searchable: false },
      // searched but shown under the name
      { data: 'address', name: 'address', visible: false },
      { data: 'email', name: 'email', visible: false }
    ],
    order: [[1, 'asc']],
    autoWidth: false,
    language: { processing: 'Loading…', emptyTable: 'No customers match.', zeroRecords: 'No customers match.' }
  });

  $('.cu-chip').on('click', function () {
    $('.cu-chip').removeClass('on'); $(this).addClass('on');
    terms = $(this).data('t') || ''; table.ajax.reload();
  });
  $('#cuGrp, #cuSm').on('change', function () { table.ajax.reload(); });
  // (2026-11-26) the Excel follows the filters on screen
  $('#cuExport').on('click', function (e) {
    e.preventDefault();
    var p = $.param({ terms: terms, group: $('#cuGrp').val() || '', salesman: $('#cuSm').val() || '', q: $('#cuQ').val() || '' });
    window.location = this.href + '?' + p;
  });
  var tmr;
  $('#cuQ').on('input', function () { var v = this.value; clearTimeout(tmr); tmr = setTimeout(function () { table.search(v).draw(); }, 300); });
});
</script>
@endsection
