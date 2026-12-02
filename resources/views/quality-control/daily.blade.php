@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $isNew = !$sheet;
    $nf = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
@endphp
<style>
    .qcd .qcd-tabs { display:flex; gap:6px; margin-bottom:12px; flex-wrap:wrap; }
    .qcd .qcd-tabs a { padding:6px 14px; border-radius:999px; border:1px solid var(--pf-border); color:var(--pf-muted); font-size:12.5px; font-weight:600; text-decoration:none; }
    .qcd .qcd-tabs a.on { background:var(--pf-accent); border-color:var(--pf-accent); color:#fff; }
    .qcd .qcd-wrap { overflow-x:auto; border:1px solid #e6e8ef; border-radius:8px; margin-top:12px; }
    .qcd table.qcd-grid { width:max-content; min-width:100%; border-collapse:separate; border-spacing:0; font-size:12.5px; }
    .qcd .qcd-grid th { background:#f5f6fa; color:#4b5563; font-size:10.5px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; padding:8px; border-bottom:1px solid #e6e8ef; white-space:nowrap; position:sticky; top:0; }
    .qcd .qcd-grid td { padding:5px 8px; border-bottom:1px solid #f0f1f5; vertical-align:middle; white-space:nowrap; background:#fff; }
    .qcd .qcd-grid tr:hover td { background:#fafaff; }
    .qcd .qcd-grid td.prod { white-space:normal; min-width:220px; max-width:300px; }
    .qcd .qcd-grid .sub { font-size:11px; color:var(--pf-muted); }
    .qcd .qcd-grid input, .qcd .qcd-grid select { height:30px; border:1px solid var(--pf-border); border-radius:6px; padding:2px 8px; font-size:12.5px; width:110px; background:#fff; }
    .qcd .qcd-grid input:focus, .qcd .qcd-grid select:focus { outline:none; border-color:var(--pf-accent); box-shadow:0 0 0 3px rgba(75,73,172,.12); }
    .qcd .qcd-grid input.w-rem { width:180px; } .qcd .qcd-grid input.w-ini { width:70px; }
    .qcd .qcd-grid tr.saved td:first-child { box-shadow: inset 3px 0 0 #16a34a; }
    .qcd .fill { cursor:pointer; color:var(--pf-accent); margin-left:4px; font-size:13px; }
    .qcd .qcd-grid select.st-Pass { background:#ecfdf3; color:#166534; } .qcd .qcd-grid select.st-Fail { background:#fef2f2; color:#991b1b; } .qcd .qcd-grid select.st-Hold { background:#fffbeb; color:#92400e; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>QC Daily Sheets</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form qcd">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Every production of the date is listed — fill the parameters, save, then print the record.</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('qc.daily.list') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-format-list-bulleted"></i> Saved sheets</a>
                            @if($sheet)
                                <a href="{{ route('qc.daily.print', ['report' => $report, 'date' => $date, 'location' => $location]) }}" target="_blank" class="btn btn-sm btn-primary"><i class="mdi mdi-printer"></i> Print {{ $def['short'] }}</a>
                            @endif
                        </div>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
                    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

                    <div class="qcd-tabs">
                        @foreach($reports as $k => $r)
                            <a href="{{ route('qc.daily', ['report' => $k, 'date' => $date, 'location' => $location]) }}" class="{{ $k === $report ? 'on' : '' }}">{{ $r['short'] }}</a>
                        @endforeach
                    </div>

                    <form method="get" class="pf-header">
                        <input type="hidden" name="report" value="{{ $report }}">
                        <div class="pf-grid">
                            <div class="pf-field span-2">
                                <label>Date</label>
                                <input type="date" class="form-control" name="date" value="{{ $date }}" onchange="this.form.submit()">
                            </div>
                            <div class="pf-field span-2">
                                <label class="required">Location</label>
                                <select class="form-control" name="location" onchange="this.form.submit()">
                                    @forelse($locations as $l)
                                        <option value="{{ $l }}" {{ $location === $l ? 'selected' : '' }}>Location {{ $l }}</option>
                                    @empty
                                        <option value="">No location codes set up</option>
                                    @endforelse
                                </select>
                            </div>
                            <div class="pf-field span-3">
                                <label class="required">QC parameter type</label>
                                <select class="form-control" name="type_id" onchange="this.form.submit()">
                                    <option value="">Select the parameter type of this report</option>
                                    @foreach($types as $t)
                                        <option value="{{ $t->id }}" {{ (int) $typeId === (int) $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="pf-field span-2" style="display:flex; align-items:flex-end;">
                                <label style="display:flex !important; align-items:center; gap:6px; text-transform:none !important; font-size:12.5px !important; color:var(--pf-text) !important; margin:0 0 8px !important; cursor:pointer;">
                                    <input type="checkbox" name="all" value="1" {{ $allTypes ? 'checked' : '' }} onchange="this.form.submit()"> All products
                                </label>
                            </div>
                            <div class="pf-field span-3" style="text-align:right; align-self:end; grid-column: span 3;">
                                <span class="pf-status {{ $sheet ? 's-2' : 's-1' }}">{{ $sheet ? 'Saved' : 'Not saved yet' }}</span>
                                <div class="pf-sub" style="margin-top:4px;">{{ count($rows) }} production{{ count($rows) === 1 ? '' : 's' }} · {{ sys_date($date) }}{{ $location ? ' · location ' . $location : '' }}</div>
                            </div>
                        </div>
                    </form>

                    @if(!$typeId)
                        <div class="pf-warn">Select the QC parameter type for <strong>{{ $def['short'] }}</strong>. Its parameters (defined under QC parameters) become the columns of this record.</div>
                    @elseif($params->isEmpty())
                        <div class="pf-warn">This parameter type has no parameters yet — add them under QC parameters (e.g. {{ $report === 'inspection' ? 'Packaging, Weight, Labelling, Colour, Texture, Shape, Taste' : 'Net Weight, Storage Location, Storage Unit Temperature, Person Responsible' }}).</div>
                    @endif

                    @if($typeId)
                    <form method="post" action="{{ route('qc.daily.save') }}" id="qcdForm">
                        @csrf
                        <input type="hidden" name="report" value="{{ $report }}">
                        <input type="hidden" name="date" value="{{ $date }}">
                        <input type="hidden" name="type_id" value="{{ $typeId }}">
                        <input type="hidden" name="location" value="{{ $location }}">

                        <div class="qcd-wrap">
                            <table class="qcd-grid">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Product</th>
                                        @if($def['brand'])<th>Brand / Variety</th>@endif
                                        <th>Batch</th>
                                        <th>Prod. date</th>
                                        <th>Expiry</th>
                                        @foreach($params as $p)
                                            <th>{{ $paramName($p) }} <i class="mdi mdi-arrow-down-bold-box-outline fill" data-col="p{{ $p->id }}" title="Copy the first value down to the empty rows"></i></th>
                                        @endforeach
                                        @if($def['overall'])<th>Overall status <i class="mdi mdi-arrow-down-bold-box-outline fill" data-col="st" title="Copy down"></i></th>@endif
                                        <th>Remarks</th>
                                        @if($def['initial'])<th>QC initial</th>@endif
                                    </tr>
                                </thead>
                                <tbody>
                                @forelse($rows as $i => $r)
                                    @php
                                        $pr = $r['production']; $line = $r['line']; $v = $r['values'];
                                        $base = 'rows[' . $pr->id . ']'; $ok = 'rows.' . $pr->id;
                                    @endphp
                                    <tr class="{{ $line ? 'saved' : '' }}">
                                        <td style="color:var(--pf-muted);">{{ $i + 1 }}</td>
                                        <td class="prod"><strong>{{ $r['product']->name ?? ('#' . $pr->product_id) }}</strong>
                                            <div class="sub">{{ $pr->invoice_no }} · {{ $nf($pr->quantity) }} @if((int) $pr->status !== 2)<span class="pf-status s-1" style="padding:1px 7px;">Pending</span>@endif</div></td>
                                        @if($def['brand'])<td>{{ $r['brand'] ?: '—' }}</td>@endif
                                        <td><strong>{{ $pr->batch_no ?: '—' }}</strong></td>
                                        <td>{{ $pr->in_date ? sys_date($pr->in_date) : '—' }}</td>
                                        <td>{{ $pr->expiry_date ? sys_date($pr->expiry_date) : '—' }}</td>
                                        @foreach($params as $p)
                                            @php
                                                $pn = mb_strtolower($paramName($p));
                                                $val = $v[$p->id] ?? null;
                                                if ($val === null && !$line && (str_contains($pn, 'person') || str_contains($pn, 'responsible'))) {
                                                    $val = 'QC';   // suggestion for a new line
                                                }
                                            @endphp
                                            <td><input type="text" name="{{ $base }}[p][{{ $p->id }}]" value="{{ old($ok . '.p.' . $p->id, $val) }}" data-col="p{{ $p->id }}" list="qcdOk" maxlength="100"></td>
                                        @endforeach
                                        @if($def['overall'])
                                            @php $st = old($ok . '.status', $line->overall_status ?? ''); @endphp
                                            <td><select name="{{ $base }}[status]" data-col="st" class="st-{{ $st }}">
                                                <option value=""></option>
                                                @foreach(['Pass', 'Fail', 'Hold'] as $o)<option value="{{ $o }}" {{ $st === $o ? 'selected' : '' }}>{{ $o }}</option>@endforeach
                                            </select></td>
                                        @endif
                                        <td><input type="text" class="w-rem" name="{{ $base }}[remarks]" value="{{ old($ok . '.remarks', $line->remarks ?? '') }}" maxlength="255"></td>
                                        @if($def['initial'])
                                            <td><input type="text" class="w-ini" name="{{ $base }}[initial]" value="{{ old($ok . '.initial', $line->qc_initial ?? $userInitials) }}" maxlength="50"></td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="20" class="pf-empty" style="text-align:left;">No production on {{ sys_date($date) }}{{ $location ? ' in location ' . $location : '' }}{{ $allTypes ? '' : ' (finished products)' }}.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        <datalist id="qcdOk"><option value="OK"><option value="Not OK"><option value="Acceptable"><option value="F.G STORE"></datalist>

                        <div class="pf-header" style="margin:14px 0 0;">
                            <div class="pf-grid">
                                <div class="pf-field" style="grid-column: span 8;">
                                    <label>Remarks</label>
                                    <input type="text" class="form-control" name="sheet_remarks" value="{{ old('sheet_remarks', $sheet->remarks ?? '') }}" maxlength="1000">
                                </div>
                                <div class="pf-field span-4">
                                    <label>Verified by</label>
                                    <input type="text" class="form-control" value="{{ $userName }}" readonly title="The user who saves the sheet">
                                </div>
                            </div>
                        </div>
                        <div class="pf-note">A row is saved once any parameter, status or remark is filled. Rows left empty are not part of the record.</div>

                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary" {{ count($rows) ? '' : 'disabled' }}><i class="mdi mdi-content-save"></i> Save</button>
                            @if($sheet)
                                <a href="{{ route('qc.daily.print', ['report' => $report, 'date' => $date, 'location' => $location]) }}" target="_blank" class="btn btn-light"><i class="mdi mdi-printer"></i> Print</a>
                            @endif
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script>
(function () {
    // copy the first filled value of a column down to its empty cells
    document.querySelectorAll('.qcd .fill').forEach(function (b) {
        b.addEventListener('click', function () {
            var cells = document.querySelectorAll('[data-col="' + b.dataset.col + '"]:not(i)'), first = null;
            cells.forEach(function (c) { if (first === null && c.value) first = c.value; });
            if (first === null) return;
            cells.forEach(function (c) { if (!c.value) { c.value = first; c.dispatchEvent(new Event('change')); } });
        });
    });
    document.querySelectorAll('.qcd select[data-col="st"]').forEach(function (s) {
        s.addEventListener('change', function () { s.className = 'st-' + s.value; });
    });
})();
</script>
@endsection
