@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .ppl .filters { display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; margin-bottom:8px; }
    .ppl .filters .pf-field { min-width:200px; }
    .ppl .stats { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
    .ppl .stat { border:1px solid #e2e8f0; border-radius:8px; padding:6px 12px; background:#fff; font-size:12px; color:#64748b; }
    .ppl .stat b { display:block; font-size:16px; color:#0f172a; }
    .ppl .stat.warn { border-color:#fed7aa; background:#fff7ed; }
    .ppl .stat.warn b { color:#9a3412; }
    .ppl .pf-table td, .ppl .pf-table th { white-space:nowrap; vertical-align:middle; }
    .ppl .pf-table th:nth-child(1), .ppl .pf-table td:nth-child(1) { width:48px; color:#64748b; }
    .ppl .pf-table th:nth-child(4), .ppl .pf-table td:nth-child(4) { width:34%; min-width:380px; }
    .ppl .pf-table td:nth-child(4) { white-space:normal; line-height:1.35; }
    .ppl .pf-table td:nth-child(5) { text-align:right; font-variant-numeric:tabular-nums; font-weight:600; }
    .ppl .act { display:flex; gap:4px; justify-content:flex-end; }
    .ppl .age { display:inline-block; font-size:11px; font-weight:600; padding:2px 8px; border-radius:999px; }
    .ppl .age.a0 { background:#ecfdf5; color:#047857; }
    .ppl .age.a1 { background:#f1f5f9; color:#475569; }
    .ppl .age.a2 { background:#fef9c3; color:#854d0e; }
    .ppl .age.a3 { background:#fee2e2; color:#991b1b; }
    .ppl .table-wrap { overflow-x:auto; }
    .ppl .dataTables_wrapper .dataTables_filter input { height:31px; border:1px solid #cbd5e1; border-radius:6px; padding:0 8px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Pending Productions</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form ppl">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Saved productions waiting to be confirmed.</div>
                        </div>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger" style="margin-bottom:12px;">{{ session('error') }}</div>@endif
                    @if($errors->any())<div class="alert alert-danger" style="margin-bottom:12px;">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif

                    <div class="stats">
                        <div class="stat"><b>{{ $summary['total'] ?? 0 }}</b>pending</div>
                        <div class="stat"><b>{{ $summary['today'] ?? 0 }}</b>dated today</div>
                        <div class="stat {{ ($summary['old'] ?? 0) ? 'warn' : '' }}"><b>{{ $summary['old'] ?? 0 }}</b>older than 3 days</div>
                    </div>

                    <form id="filterForm" class="filters">
                        <div class="pf-field">
                            <label>Location</label>
                            <select name="location" id="location" class="form-control form-control-sm">
                                <option value="">All locations</option>
                                @foreach($warehouse as $loc)
                                    <option value="{{ $loc->id }}" {{ (string) $selectedLocation === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="pf-field">
                            <label>Work center</label>
                            <select name="workcenter" id="workcenter" class="form-control form-control-sm">
                                <option value="">All work centers</option>
                                @foreach($workCenters as $wc)
                                    <option value="{{ $wc->id }}" {{ (string) $selectedWorkcenter === (string) $wc->id ? 'selected' : '' }}>{{ $wc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="resetBtn">Clear</button>
                    </form>

                    <div class="table-wrap">
                        <table class="table pf-table" id="pendingTable" style="width:100%;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Production no.</th>
                                    <th>Product</th>
                                    <th style="text-align:right;">Qty</th>
                                    <th>Unit</th>
                                    <th>Work center</th>
                                    <th>Location</th>
                                    <th>Waiting</th>
                                    <th style="width:170px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
$(function () {
    const table = $('#pendingTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 25,
        ajax: {
            url: @json(url('pending-production')),
            type: 'GET',
            data: d => { d.location = $('#location').val(); d.workcenter = $('#workcenter').val(); },
        },
        order: [[2, 'desc']],
        columnDefs: [
            { targets: [0, 3, 5, 6, 7, 9], orderable: false },
            { targets: 4, className: 'text-right' },
        ],
        language: { search: '', searchPlaceholder: 'Search production no., product, work center', processing: 'Loading…',
                    emptyTable: 'No pending productions.', info: '_START_–_END_ of _TOTAL_', infoEmpty: '0 pending', infoFiltered: '(of _MAX_)' },
    });

    function applyFilters() {
        const p = new URLSearchParams();
        if ($('#location').val()) p.set('location', $('#location').val());
        if ($('#workcenter').val()) p.set('workcenter', $('#workcenter').val());
        history.replaceState({}, '', location.pathname + (p.toString() ? '?' + p : ''));
        table.ajax.reload();
    }
    $('#location, #workcenter').on('change', applyFilters);
    $('#filterForm').on('submit', e => { e.preventDefault(); applyFilters(); });
    $('#resetBtn').on('click', () => { $('#location, #workcenter').val(''); applyFilters(); });
});
</script>
@endsection
