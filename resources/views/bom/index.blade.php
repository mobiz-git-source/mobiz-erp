@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .boml .act { display:flex; gap:4px; justify-content:flex-end; }
    .boml .act form { margin:0; }
    .boml .pf-table td, .boml .pf-table th { white-space:nowrap; vertical-align:middle; }
    .boml .pf-table th:nth-child(1), .boml .pf-table td:nth-child(1) { width:56px; color:#64748b; }
    .boml .pf-table th:nth-child(3), .boml .pf-table td:nth-child(3) { width:34%; min-width:300px; white-space:normal; }
    .boml .pf-table td:nth-child(3) { line-height:1.35; }
    .boml .muted { color:#94a3b8; }
    .boml .bom-miss { display:inline-block; font-size:11px; font-weight:600; padding:2px 8px; border-radius:999px; background:#fff7ed; color:#9a3412; border:1px solid #fed7aa; }
    .boml .bom-req, .boml .bom-pack { font-size:10px; font-weight:700; padding:1px 5px; border-radius:4px; background:#ffedd5; color:#9a3412; margin-left:4px; }
    .boml .bom-pack { background:#eef0ff; color:#4b49ac; }
    .boml .table-wrap { overflow-x:auto; }
    .boml .dataTables_wrapper .dataTables_filter input { height:31px; border:1px solid #cbd5e1; border-radius:8px; padding:0 8px; }
    .boml .dataTables_wrapper .dataTables_length select { height:31px; border-radius:8px; }
    /* summary cards = filters */
    .boml .bcards { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:10px; margin:0 0 12px; }
    .boml .bcard { text-align:left; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:10px 12px; cursor:pointer; font:inherit; color:inherit;
                   display:flex; flex-direction:column; gap:2px; transition:border-color .15s, box-shadow .15s; }
    .boml .bcard:hover { border-color:#c7c6f0; box-shadow:0 6px 16px -10px rgba(75,73,172,.45); }
    .boml .bcard.on { border-color:#4b49ac; box-shadow:0 0 0 2px rgba(75,73,172,.18); }
    .boml .bcard span { font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; }
    .boml .bcard b { font-size:20px; color:#0f172a; }
    .boml .bcard small { font-size:12px; color:#64748b; }
    .boml .bcard.bad b, .boml .bcard.bad span i { color:#b91c1c; }
    .boml .bcard.warn b, .boml .bcard.warn span i { color:#c2410c; }
    /* (2026-11-14) filter bar */
    .boml .bfil { display:grid; grid-template-columns:2fr 1.3fr 1.3fr .9fr 1fr 1fr 1fr 1fr auto; gap:10px; align-items:end; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px; margin:0 0 12px; }
    .boml .bfil label { display:block; font-size:10.5px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#64748b; margin-bottom:4px; }
    .boml .bfil select, .boml .bfil input { width:100%; height:34px; border:1px solid #cbd5e1; border-radius:8px; padding:0 8px; font-size:13px; background:#fff; }
    .boml .bfil .select2-container { width:100% !important; }
    .boml .bfil .select2-container .select2-selection--single { height:34px !important; border:1px solid #cbd5e1 !important; border-radius:8px !important; }
    .boml .bfil .select2-container .select2-selection--single .select2-selection__rendered { line-height:32px !important; font-size:13px; }
    .boml .bfil .select2-container .select2-selection--single .select2-selection__arrow { height:32px !important; }
    .boml .bfil .clr { height:34px; white-space:nowrap; }
    .boml .bfil-n { font-size:12px; color:#64748b; margin:-4px 0 10px; }
    .boml .bfil-n b { color:#4b49ac; }
    @media (max-width: 1300px) { .boml .bfil { grid-template-columns:repeat(4, 1fr); } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Bills of Materials</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form boml">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Components and by-products per product and work center. Quantities are for 1 unit of the product made.</div>
                        </div>
                        <a href="{{ route('bom/create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> New BOM</a>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('info'))<div class="pf-warn" style="margin:0 0 12px;">{{ session('info') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger" style="margin-bottom:12px;">{{ session('error') }}</div>@endif
                    @if($errors->any())<div class="alert alert-danger" style="margin-bottom:12px;">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif

                    <div class="bcards">
                        <button type="button" class="bcard on" data-f="">
                            <span><i class="mdi mdi-file-tree-outline"></i> All BOMs</span><b>{{ number_format($totalBoms ?? 0) }}</b>
                            <small>{{ number_format($unusedBoms ?? 0) }} never used in a production</small>
                        </button>
                        @if($wrongUnit ?? 0)
                        <button type="button" class="bcard {{ ($wrongUnit ?? 0) ? 'bad' : '' }}" data-f="wrong_unit">
                            <span><i class="mdi mdi-package-variant-closed-remove"></i> Packing BOM, wrong unit</span><b>{{ $wrongUnit ?? 0 }}</b>
                            <small>{{ ($wrongUnit ?? 0) ? 'productions from these are blocked — fix the unit' : 'every packing BOM uses a packing unit' }}</small>
                        </button>
                        @endif
                        @if($noArea ?? 0)
                        <button type="button" class="bcard {{ ($noArea ?? 0) ? 'bad' : '' }}" data-f="no_area">
                            <span><i class="mdi mdi-map-marker-off-outline"></i> No production area</span><b>{{ $noArea ?? 0 }}</b>
                            <small>{{ ($noArea ?? 0) ? 'mandatory — productions can\'t use these' : 'every BOM has its area' }}</small>
                        </button>
                        @endif
                        @if($missingBy ?? 0)
                        <button type="button" class="bcard {{ ($missingBy ?? 0) ? 'warn' : '' }}" data-f="missing_by">
                            <span><i class="mdi mdi-alert-outline"></i> Missing by-product</span><b>{{ $missingBy ?? 0 }}</b>
                            <small>{{ ($missingBy ?? 0) ? 'the work center requires one' : 'none missing' }}</small>
                        </button>
                        @endif
                    </div>

                    {{-- (2026-11-14) filters: combine with the cards above and the search box --}}
                    <div class="bfil" id="bomFilters">
                        <div><label>Product</label>
                            <select id="fProduct" class="s2"><option value="">All products</option>@foreach($fProducts ?? [] as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
                        <div><label>Work center</label>
                            <select id="fWc"><option value="">All</option>@foreach($fWcs ?? [] as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
                        <div><label>Production area</label>
                            <select id="fArea"><option value="">All</option>@foreach($fAreas ?? [] as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
                        <div><label>Unit</label>
                            <select id="fUnit"><option value="">All</option>@foreach($fUnits ?? [] as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
                        <div><label>By-product</label>
                            <select id="fBy"><option value="">All</option><option value="with">With by-product</option><option value="without">Without</option></select></div>
                        <div><label>Usage</label>
                            <select id="fUsed"><option value="">All</option><option value="used">Used in production</option><option value="unused">Never used</option></select></div>
                        <div><label>From</label><input type="date" id="fFrom"></div>
                        <div><label>To</label><input type="date" id="fTo"></div>
                        <div><button type="button" class="btn btn-sm btn-outline-secondary clr" id="fClear"><i class="mdi mdi-filter-remove-outline"></i> Clear</button></div>
                    </div>
                    <div class="bfil-n" id="bomFilterNote"></div>

                    <div class="table-wrap">
                        <table class="table pf-table" id="bomTable" style="width:100%;">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>BOM no.</th>
                                    <th>Product</th>
                                    <th>Work center</th>
                                    <th title="Quantity this BOM makes">Makes</th>
                                    <th>Production area</th>
                                    <th style="text-align:center;">Components</th>
                                    <th style="text-align:center;">By-products</th>
                                    <th style="width:110px;"></th>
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
    let filter = '';
    const table = $('#bomTable').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 25,
        ajax: {
            url: @json(url('bom/list')),
            type: 'GET',
            data: d => {
                d.missing_by = filter === 'missing_by' ? '1' : '0'; d.wrong_unit = filter === 'wrong_unit' ? '1' : '0'; d.no_area = filter === 'no_area' ? '1' : '0';
                d.f_product = $('#fProduct').val() || ''; d.f_wc = $('#fWc').val() || ''; d.f_area = $('#fArea').val() || ''; d.f_unit = $('#fUnit').val() || '';
                d.f_by = $('#fBy').val() || ''; d.f_used = $('#fUsed').val() || ''; d.f_from = $('#fFrom').val() || ''; d.f_to = $('#fTo').val() || '';
            },
        },
        order: [[1, 'desc']],
        columnDefs: [
            { targets: [0, 2, 3, 4, 5, 6, 7, 8], orderable: false },
            { targets: [6, 7], className: 'text-center' },
            { targets: 0, className: 'text-muted' },
        ],
        language: { search: '', searchPlaceholder: 'Search BOM no., product, work center', processing: 'Loading…' },
    });
    // (2026-11-14) filter bar
    const FIDS = ['#fProduct', '#fWc', '#fArea', '#fUnit', '#fBy', '#fUsed', '#fFrom', '#fTo'];
    if ($.fn.select2) $('#fProduct').select2({ width: '100%', placeholder: 'All products', allowClear: true });
    $(FIDS.join(',')).on('change', function () { table.ajax.reload(); });
    $('#fClear').on('click', function () { FIDS.forEach(id => $(id).val('')); $('#fProduct').trigger('change.select2'); table.ajax.reload(); });
    table.on('xhr.dt', function (e, settings, json) {
        const n = FIDS.filter(id => $(id).val()).length;
        $('#bomFilterNote').html(n && json ? '<b>' + json.recordsFiltered.toLocaleString() + '</b> of ' + json.recordsTotal.toLocaleString() + ' BOMs match the ' + n + ' filter' + (n === 1 ? '' : 's') : '');
    });

    $('.bcard').on('click', function () {
        filter = $(this).data('f') || '';
        $('.bcard').removeClass('on'); $(this).addClass('on');
        table.ajax.reload();
    });
});
</script>
@endsection
