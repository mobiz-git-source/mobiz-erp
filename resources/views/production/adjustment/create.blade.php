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
                                    <input type="text" class="form-control" name="production_no" value="{{ old('production_no') }}" placeholder="e.g. PD31216" autocomplete="off">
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
})();
</script>
@endsection
