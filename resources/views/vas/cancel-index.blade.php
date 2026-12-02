@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>.prod-form .pf-status { white-space: nowrap; word-break: normal; }</style>
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed'];
    $statusClass  = [0 => 's-0', 1 => 's-1', 2 => 's-2'];
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Cancel VAS</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Open a VAS to review it and cancel. Confirmed VAS have their stock, GL and cost reversed.</div>
                        </div>
                        <a href="{{ route('vas.list') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-format-list-bulleted"></i> All VAS</a>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

                    <form method="get" class="pf-header">
                        <div class="pf-grid">
                            <div class="pf-field span-4">
                                <label>Search</label>
                                <input type="text" class="form-control" name="q" value="{{ $q }}" placeholder="VAS no, batch or definition">
                            </div>
                            <div class="pf-field span-2">
                                <label>Status</label>
                                <select class="form-control" name="status">
                                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Pending + Confirmed</option>
                                    <option value="1" {{ $status === '1' ? 'selected' : '' }}>Pending</option>
                                    <option value="2" {{ $status === '2' ? 'selected' : '' }}>Confirmed</option>
                                    <option value="0" {{ $status === '0' ? 'selected' : '' }}>Cancelled</option>
                                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                                </select>
                            </div>
                            <div class="pf-field span-2">
                                <label>From</label>
                                <input type="date" class="form-control" name="from_date" value="{{ $from }}">
                            </div>
                            <div class="pf-field span-2">
                                <label>To</label>
                                <input type="date" class="form-control" name="to_date" value="{{ $to }}">
                            </div>
                            <div class="pf-field span-2" style="display:flex; align-items:flex-end; gap:6px;">
                                <button class="btn btn-primary" style="height:34px;"><i class="mdi mdi-magnify"></i> Filter</button>
                                <a href="{{ route('vas.cancel.index') }}" class="btn btn-outline-secondary" style="height:34px;">Reset</a>
                            </div>
                        </div>
                    </form>

                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:50px;">#</th>
                                <th style="width:120px;">VAS No</th>
                                <th style="width:110px;">Date</th>
                                <th>Definition</th>
                                <th>Activity</th>
                                <th>Location</th>
                                <th style="width:120px;">Batch</th>
                                <th style="width:120px;">Status</th>
                                <th style="width:90px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($vasList as $i => $v)
                            <tr>
                                <td>{{ $vasList->firstItem() + $i }}</td>
                                <td><a href="{{ route('vas.cancel.page', $v->id) }}">{{ $v->invoice_no }}</a></td>
                                <td>{{ $v->vas_date ? sys_date($v->vas_date) : '' }}</td>
                                <td>{{ $v->vasDefinition->name ?? '' }}</td>
                                <td>{{ $v->vasActivity->name ?? '' }}</td>
                                <td>{{ $v->locationStore->name ?? '' }}</td>
                                <td>{{ $v->batch_no ?: '-' }}</td>
                                <td style="white-space:nowrap !important; word-break:normal !important;"><span class="pf-status {{ $statusClass[(int) $v->status] ?? '' }}">{{ $statusLabels[(int) $v->status] ?? $v->status }}</span></td>
                                <td style="text-align:right;">
                                    <a href="{{ route('vas.cancel.page', $v->id) }}" class="btn btn-sm btn-outline-primary btn-sm-icon">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="pf-empty">No VAS found</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    <div style="margin-top:12px;">{{ $vasList->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
