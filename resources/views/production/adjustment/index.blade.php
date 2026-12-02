@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Draft', 2 => 'Posted'];
    $statusClass  = [0 => 's-0', 1 => 's-1', 2 => 's-2'];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Adjustments</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Early confirm, late production and quantity corrections — posted today, without reopening shifts.</div>
                        </div>
                        <a href="{{ route('production.adjustment.create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> New adjustment</a>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul style="margin:0;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <form method="get" style="display:flex; gap:8px; align-items:center; margin-bottom:10px; flex-wrap:wrap;">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:260px;"
                               placeholder="Search production no, PA no or product" autocomplete="off">
                        <select name="type" class="form-control form-control-sm" style="width:200px;" onchange="this.form.submit()">
                            <option value="">All types</option>
                            @foreach($types as $k => $label)
                                <option value="{{ $k }}" {{ request('type') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="status" class="form-control form-control-sm" style="width:150px;" onchange="this.form.submit()">
                            <option value="">All statuses</option>
                            @foreach([1 => 'Draft', 2 => 'Posted', 0 => 'Cancelled'] as $k => $label)
                                <option value="{{ $k }}" {{ request('status') !== null && request('status') !== '' && (string) request('status') === (string) $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-magnify"></i> Search</button>
                        @if(request('q') || request('type') || (request('status') !== null && request('status') !== ''))
                            <a href="{{ route('production.adjustment.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                        @endif
                    </form>

                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:100px;">PA No</th>
                                <th style="width:115px; white-space:nowrap;">Date</th>
                                <th style="width:150px;">Type</th>
                                <th style="width:110px;">Production</th>
                                <th>Product</th>
                                <th style="width:120px;">Work Center</th>
                                <th style="width:170px;">Shift</th>
                                <th>Reason</th>
                                <th style="width:120px;">Status</th>
                                <th style="width:120px;">Recalculation</th>
                                <th style="width:110px;">By</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($rows as $r)
                            <tr>
                                <td><a href="{{ route('production.adjustment.view', $r->id) }}">{{ $r->adjustment_no }}</a></td>
                                <td style="white-space:nowrap;">{{ sys_date($r->adjustment_date) }}</td>
                                <td>{{ $types[$r->type] ?? $r->type }}</td>
                                <td>{{ $r->production_no }}</td>
                                <td>{{ $r->product_name }}</td>
                                <td>{{ $r->work_center_name }}</td>
                                <td>{{ $r->shift_date ? sys_date($r->shift_date) . ' · ' : '' }}{{ $r->shift_name }}</td>
                                {{-- (2026-11-27) reason: up to 2 lines on the list, the full text on hover --}}
                                <td style="white-space:normal;max-width:320px;"><div title="{{ $r->reason }}" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;cursor:{{ mb_strlen((string) $r->reason) > 70 ? 'help' : 'default' }};">{{ $r->reason }}</div></td>
                                <td style="white-space:nowrap;"><span class="pf-status {{ $statusClass[(int) $r->status] ?? '' }}" style="white-space:nowrap;">{{ $statusLabels[(int) $r->status] ?? $r->status }}</span></td>
                                <td style="white-space:nowrap;">
                                    @php
                                        $rc = $r->cascade_status ?? null;
                                        $rcStuck = $rc === 'running' && $r->updated_at && \Carbon\Carbon::parse($r->updated_at)->lt(now()->subMinutes(30));
                                    @endphp
                                    @if($rc)
                                        <span class="pf-status {{ ['queued' => 's-1', 'running' => 's-5', 'done' => 's-2', 'warning' => 's-1', 'failed' => 's-0'][$rc] ?? '' }}" style="white-space:nowrap;"
                                              title="{{ $rcStuck ? 'Running for more than 30 minutes — open it and click Recalculate again' : ($rc === 'warning' ? 'Some productions could not be costed and kept their old cost — open it to see which' : '') }}">
                                            {{ ['queued' => 'Queued', 'running' => 'Running…', 'done' => 'Done', 'warning' => 'Done, with warnings', 'failed' => 'Failed'][$rc] ?? $rc }}{{ $rcStuck || $rc === 'warning' ? ' ⚠' : '' }}
                                        </span>
                                    @else
                                        <span style="color:#9ca3af;">—</span>
                                    @endif
                                </td>
                                <td>{{ $r->user_name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="pf-empty">{{ request('q') ? 'No adjustment matches "' . request('q') . '"' : ((request('type') || (request('status') !== null && request('status') !== '')) ? 'No adjustment matches the filters' : 'No adjustments yet') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    <div style="margin-top:12px;">{{ $rows->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
