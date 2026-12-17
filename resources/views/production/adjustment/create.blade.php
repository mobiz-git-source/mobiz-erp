@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .pa-types { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-bottom:14px; }
    .pa-type { border:1px solid #e5e7eb; border-radius:8px; padding:10px 12px; cursor:pointer; display:block; margin:0; }
    .pa-type input { margin-right:6px; }
    .pa-type strong { font-size:13px; }
    .pa-type span { display:block; font-size:12px; color:#6b7280; margin-top:4px; line-height:1.4; }
    .pa-type.active { border-color:#4f46e5; background:#eef2ff; }
    .pa-panel { display:none; }
    .pa-panel.active { display:block; }
    @media (max-width: 768px) { .pa-types { grid-template-columns:1fr; } }
    /* (2026-12-17) batch picker */
    @media (min-width: 1200px) { .prod-form .span-9 { grid-column: span 9; } }
    .pa-batch { display:flex; gap:8px; align-items:center; }
    .pa-batch select { flex:1; }
    .pa-plist { margin-top:8px; border:1px solid #e5e7eb; border-radius:8px; max-height:300px; overflow:auto; display:none; }
    .pa-plist table { width:100%; border-collapse:collapse; font-size:13px; }
    .pa-plist th { position:sticky; top:0; background:#f8fafc; color:#64748b; font-size:11px; text-transform:uppercase; letter-spacing:.03em; text-align:left; padding:6px 10px; border-bottom:1px solid #e5e7eb; }
    .pa-plist td { padding:6px 10px; border-bottom:1px solid #f1f5f9; }
    .pa-plist td.num { text-align:right; font-variant-numeric:tabular-nums; }
    .pa-plist tr.pick { cursor:pointer; }
    .pa-plist tr.pick:hover td { background:#eef2ff; }
    .pa-plist tr.on td { background:#e0e7ff; font-weight:600; }
    .pa-hint { font-size:12px; color:#6b7280; margin-top:4px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Production Adjustment</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Posted with today's date. Closed shifts are not reopened.</div>
                        </div>
                        <a href="{{ route('production.adjustment.index') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-format-list-bulleted"></i> Adjustments</a>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form method="post" action="{{ route('production.adjustment.store') }}" id="paForm">
                        @csrf
                        <div class="pa-types">
                            <label class="pa-type" data-type="correction">
                                <input type="radio" name="type" value="correction" {{ $type === 'correction' ? 'checked' : '' }}>
                                <strong>Quantity correction</strong>
                                <span>A confirmed production of a closed shift has a wrong component or by-product quantity. The difference moves stock today.</span>
                            </label>
                            <label class="pa-type" data-type="correction_nostock" title="{{ $isManagement ? '' : 'Only management users can use this' }}">
                                <input type="radio" name="type" value="correction_nostock" {{ $type === 'correction_nostock' ? 'checked' : '' }}>
                                <strong>Correction without stock</strong> <i class="mdi mdi-lock-outline" style="font-size:13px; color:#9ca3af;"></i>
                                <span>Same as quantity correction, but no stock moves — only the production, its cost, GL and the follow-on entries are corrected. Management only.</span>
                            </label>
                            <label class="pa-type" data-type="cancel_nostock" title="{{ $isManagement ? '' : 'Only management users can use this' }}">
                                <input type="radio" name="type" value="cancel_nostock" {{ $type === 'cancel_nostock' ? 'checked' : '' }}>
                                <strong>Cancel production without stock</strong> <i class="mdi mdi-lock-outline" style="font-size:13px; color:#9ca3af;"></i>
                                <span>A confirmed production is cancelled and its GL removed, but its stock movements stay (output already sold / used). Management only.</span>
                            </label>
                            <label class="pa-type" data-type="late">
                                <input type="radio" name="type" value="late" {{ $type === 'late' ? 'checked' : '' }}>
                                <strong>Late production</strong>
                                <span>A production was never entered and its shift is already closed. You create it next, then confirm it.</span>
                            </label>
                            <label class="pa-type" data-type="early">
                                <input type="radio" name="type" value="early" {{ $type === 'early' ? 'checked' : '' }}>
                                <strong>Early confirm</strong>
                                <span>An urgent production must be in stock before End Shift. Its shift-item quantities are fixed now.</span>
                            </label>
                        </div>

                        <div class="pf-header">
                            <div class="pf-grid">
                                {{-- correction --}}
                                <div class="pf-field span-3 pa-panel" data-for="correction correction_nostock cancel_nostock">
                                    <label class="required">Production No</label>
                                    <input type="text" class="form-control" name="production_no" id="pa_prod_no" value="{{ old('production_no') }}" placeholder="e.g. PD31216" autocomplete="off">
                                    <div class="pa-hint">Type it, or pick it from its batch.</div>
                                </div>
                                {{-- (2026-12-17) pick from the batch, as on production confirm --}}
                                <div class="pf-field span-9 pf-wide pa-panel" data-for="correction correction_nostock cancel_nostock">
                                    <label>Batch</label>
                                    <div class="pa-batch">
                                        <select class="form-control" id="pa_batch"><option value="">Select a batch</option></select>
                                    </div>
                                    <div class="pa-plist" id="pa_plist"><table><thead><tr><th>Production No</th><th>Product</th><th>Work center</th><th>Date</th><th style="text-align:right">Qty</th></tr></thead><tbody></tbody></table></div>
                                </div>

                                {{-- late --}}
                                <div class="pf-field span-4 pa-panel" data-for="late">
                                    <label class="required">Closed shift</label>
                                    <select class="form-control" name="closing_id">
                                        <option value="">Select shift</option>
                                        @foreach($closings as $c)
                                            @continue(str_contains((string) $c->snapshot, '"skipped":true'))
                                            <option value="{{ $c->id }}" {{ (string) old('closing_id') === (string) $c->id ? 'selected' : '' }}>
                                                {{ $c->shift_date ? sys_date($c->shift_date) : '' }} · {{ $c->shift_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- early --}}
                                <div class="pf-field span-5 pa-panel" data-for="early">
                                    <label>Pending production (shift not closed yet)</label>
                                    <select class="form-control" name="production_id">
                                        <option value="">Select production</option>
                                        @foreach($early as $p)
                                            <option value="{{ $p->id }}" {{ (string) old('production_id') === (string) $p->id ? 'selected' : '' }}>
                                                {{ $p->invoice_no }} · {{ $productNames[$p->product_id] ?? '' }} · {{ number_format((float) $p->quantity, 3) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if($early->isEmpty())
                                        <div class="pf-note">No pending production with shift items whose shift is still open.</div>
                                    @endif
                                </div>
                                <div class="pf-field span-3 pa-panel" data-for="early">
                                    <label>Or production no</label>
                                    <input type="text" class="form-control" name="early_production_no" value="{{ old('early_production_no') }}" placeholder="e.g. PD32987" autocomplete="off">
                                    <div class="pf-note">Not in the list? Enter it — you'll see why if it can't be confirmed early.</div>
                                </div>

                                <div class="pf-field" style="grid-column:1 / -1;">
                                    <label class="required">Reason</label>
                                    <textarea class="form-control" name="reason" rows="2" maxlength="500" required placeholder="What happened and why it is corrected this way">{{ old('reason') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary"><i class="mdi mdi-arrow-right"></i> Continue</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
(function () {
    function sync() {
        var checked = document.querySelector('input[name="type"]:checked');
        var type = checked ? checked.value : '';
        document.querySelectorAll('.pa-type').forEach(function (el) { el.classList.toggle('active', el.dataset.type === type); });
        document.querySelectorAll('.pa-panel').forEach(function (el) {
            var on = el.dataset.for.split(' ').indexOf(type) >= 0;
            el.classList.toggle('active', on);
            el.querySelectorAll('input, select').forEach(function (f) { f.disabled = !on; });
        });
    }
    // Correction without stock: management only
    var isManagement = @json((bool) $isManagement), lastType = (document.querySelector('input[name="type"]:checked') || {}).value;
    document.querySelectorAll('input[name="type"]').forEach(function (r) {
        r.addEventListener('change', function () {
            if ((r.value === 'correction_nostock' || r.value === 'cancel_nostock') && !isManagement) {
                alert('Only management users can use ' + (r.value === 'cancel_nostock' ? 'Cancel production without stock.' : 'Correction without stock.'));
                var back = document.querySelector('input[name="type"][value="' + (lastType || 'correction') + '"]');
                if (back) back.checked = true;
            } else {
                lastType = r.value;
            }
            sync();
        });
    });
    sync();

    // (2026-12-17) batch picker: recent batches with confirmed productions (search by batch or production no),
    // then the batch's productions; a click fills Production No
    var url = @json(route('production.adjustment.batches'));
    var $ = window.jQuery, sel = $('#pa_batch'), list = document.getElementById('pa_plist'), no = document.getElementById('pa_prod_no');
    function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
    function fmt(d) { if (!d) return ''; var p = String(d).slice(0, 10).split('-'); return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : d; }
    sel.select2({
        width: '100%', placeholder: 'Select a batch', allowClear: true,
        ajax: { url: url, dataType: 'json', delay: 200,
            data: function (p) { return { q: p.term || '' }; },
            processResults: function (d) { return { results: d.rows.map(function (r) {
                return { id: r.batch_no, text: r.batch_no + '  ·  ' + fmt(r.in_date) + '  ·  ' + r.n + ' production' + (r.n == 1 ? '' : 's') };
            }) }; } }
    });
    sel.on('change', function () {
        var b = sel.val(), tb = list.querySelector('tbody');
        if (!b) { list.style.display = 'none'; return; }
        tb.innerHTML = '<tr><td colspan="5">Loading…</td></tr>'; list.style.display = 'block';
        fetch(url + '?batch=' + encodeURIComponent(b), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
            if (!d.rows.length) { tb.innerHTML = '<tr><td colspan="5">No confirmed productions in this batch.</td></tr>'; return; }
            tb.innerHTML = d.rows.map(function (r) {
                return '<tr class="pick' + (r.invoice_no === no.value.trim() ? ' on' : '') + '" data-no="' + esc(r.invoice_no) + '"><td>' + esc(r.invoice_no) + '</td><td>' + esc(r.product) + '</td><td>' + esc(r.work_center || '') + '</td><td>' + fmt(r.in_date) + '</td><td class="num">' + esc(Number(r.quantity).toLocaleString(undefined, { maximumFractionDigits: 3 })) + '</td></tr>';
            }).join('');
        }).catch(function () { tb.innerHTML = '<tr><td colspan="5">Could not load the batch. Try again.</td></tr>'; });
    });
    list.addEventListener('click', function (e) {
        var tr = e.target.closest('tr.pick'); if (!tr) return;
        no.value = tr.dataset.no;
        list.querySelectorAll('tr.on').forEach(function (x) { x.classList.remove('on'); });
        tr.classList.add('on');
    });
})();
</script>
@endsection
