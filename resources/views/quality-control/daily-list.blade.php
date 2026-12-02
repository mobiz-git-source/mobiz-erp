@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .qcl .pf-table td { white-space:nowrap !important; word-break:normal !important; }
    .qcl .pf-status { white-space:nowrap; }
    .qcl .act { display:flex; gap:4px; justify-content:flex-end; }
    .qcl .n-ok { color:#15803d; font-weight:600; } .qcl .n-bad { color:#be123c; font-weight:600; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Saved QC Daily Sheets</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form qcl">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Finished product inspection and sample retention records, newest first.</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            @foreach($reports as $k => $r)
                                <a href="{{ route('qc.daily', ['report' => $k]) }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> {{ $r['short'] }}</a>
                            @endforeach
                        </div>
                    </div>

                    <form method="get" class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-3">
                                <label>Report</label>
                                <select class="form-control" name="report" onchange="this.form.submit()">
                                    <option value="">All reports</option>
                                    @foreach($reports as $k => $r)<option value="{{ $k }}" {{ $report === $k ? 'selected' : '' }}>{{ $r['short'] }}</option>@endforeach
                                </select>
                            </div>
                            <div class="pf-field span-2">
                                <label>Location</label>
                                <select class="form-control" name="location" onchange="this.form.submit()">
                                    <option value="">All locations</option>
                                    @foreach($locations as $l)<option value="{{ $l }}" {{ request('location') === $l ? 'selected' : '' }}>Location {{ $l }}</option>@endforeach
                                </select>
                            </div>
                            <div class="pf-field span-2"><label>From</label><input type="date" class="form-control" name="from" value="{{ request('from') }}"></div>
                            <div class="pf-field span-2"><label>To</label><input type="date" class="form-control" name="to" value="{{ request('to') }}"></div>
                            <div class="pf-field span-2" style="display:flex; align-items:flex-end; gap:6px;">
                                <button class="btn btn-primary" style="height:34px;"><i class="mdi mdi-magnify"></i> Filter</button>
                                <a href="{{ route('qc.daily.list') }}" class="btn btn-outline-secondary" style="height:34px;">Reset</a>
                            </div>
                        </div>
                    </form>

                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:110px;">Date</th>
                                <th style="width:90px;">Location</th>
                                <th>Report</th>
                                <th>Parameter type</th>
                                <th class="num-col" style="width:90px;">Products</th>
                                <th style="width:170px;">Pass · Fail · Hold</th>
                                <th>Verified by</th>
                                <th style="width:150px;">Last saved</th>
                                <th style="width:110px; text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($sheets as $sh)
                            @php $c = $counts[$sh->id] ?? null; $def = $reports[$sh->report] ?? null; @endphp
                            <tr>
                                <td><a href="{{ route('qc.daily', ['report' => $sh->report, 'date' => $sh->sheet_date, 'location' => $sh->location_code]) }}"><strong>{{ sys_date($sh->sheet_date) }}</strong></a></td>
                                <td>{!! $sh->location_code ? '<span class="pf-pill">' . e($sh->location_code) . '</span>' : '—' !!}</td>
                                <td>{{ $def['short'] ?? $sh->report }} <span class="pf-sub">{{ $def['doc_no'] ?? '' }}</span></td>
                                <td>{{ $sh->type_name ?? '—' }}</td>
                                <td class="num-col">{{ $c->n ?? 0 }}</td>
                                <td>
                                    @if(!empty($def['overall']))
                                        <span class="n-ok">{{ $c->pass ?? 0 }}</span> · <span class="{{ ($c->fail ?? 0) ? 'n-bad' : '' }}">{{ $c->fail ?? 0 }}</span> · <span class="{{ ($c->hold ?? 0) ? 'n-bad' : '' }}">{{ $c->hold ?? 0 }}</span>
                                    @else <span class="pf-sub">—</span> @endif
                                </td>
                                <td>{{ $sh->verified_by ?: '—' }}</td>
                                <td>{{ $sh->updated_at ? \Carbon\Carbon::parse($sh->updated_at)->format('d-M-Y H:i') : '' }}<div class="pf-sub">{{ $sh->saved_by }}</div></td>
                                <td>
                                    <div class="act">
                                        <a class="btn btn-sm btn-outline-primary btn-sm-icon" href="{{ route('qc.daily', ['report' => $sh->report, 'date' => $sh->sheet_date, 'location' => $sh->location_code]) }}" title="Open / edit"><i class="mdi mdi-pencil-outline"></i></a>
                                        <a class="btn btn-sm btn-primary btn-sm-icon" target="_blank" href="{{ route('qc.daily.print', ['report' => $sh->report, 'date' => $sh->sheet_date, 'location' => $sh->location_code]) }}" title="Print"><i class="mdi mdi-printer"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="pf-empty">No saved sheets</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    <div style="margin-top:12px;">{{ $sheets->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
