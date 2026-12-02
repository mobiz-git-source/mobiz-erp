@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
@php
    $statusLabels = [0 => 'Cancelled', 1 => 'Pending', 2 => 'Confirmed'];
    $statusClass  = [0 => 's-0', 1 => 's-1', 2 => 's-2'];
    $dec = \App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2;
@endphp
<style>
    .vas-list .pf-table td { white-space: nowrap !important; word-break: normal !important; }
    .vas-list .pf-status { white-space: nowrap; }
    .vas-list .pf-table td.wrap { white-space: normal !important; }
    .vas-list .act { display:flex; gap:4px; justify-content:flex-end; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>VAS</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form vas-list">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Value added services — repacking, assorting and the like. Newest first.</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('vas.pending') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-timer-sand"></i> Pending</a>
                            <a href="{{ route('vas.create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> New VAS</a>
                        </div>
                    </div>

                    @if($message = Session::get('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ $message }}</div>@endif
                    @if($message = Session::get('error'))<div class="alert alert-danger">{{ $message }}</div>@endif

                    <form method="get" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:4px;">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:280px;"
                               placeholder="Search VAS no, batch or definition" autocomplete="off">
                        <select name="status" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                            <option value="">All statuses</option>
                            @foreach([1 => 'Pending', 2 => 'Confirmed', 0 => 'Cancelled'] as $k => $l)
                                <option value="{{ $k }}" {{ request('status') === (string) $k ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-magnify"></i> Search</button>
                        @if(request('q') || (request('status') !== null && request('status') !== ''))
                            <a href="{{ route('vas.list') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                        @endif
                    </form>

                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:50px;">#</th>
                                <th style="width:110px;">VAS No</th>
                                <th style="width:110px;">Date</th>
                                <th>Definition</th>
                                <th style="width:140px;">Location</th>
                                <th style="width:130px;">Activity</th>
                                <th style="width:110px;">Batch</th>
                                <th class="num-col" style="width:110px;">Cost</th>
                                <th style="width:125px;">Status</th>
                                <th style="width:150px; text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($vasList as $vas)
                            <tr>
                                <td style="color:var(--pf-muted);">{{ $vasList->firstItem() + $loop->index }}</td>
                                <td><a href="{{ route('vas.view', $vas->id) }}"><strong>{{ $vas->invoice_no }}</strong></a></td>
                                <td>{{ sys_date($vas->vas_date) }}</td>
                                <td class="wrap">{{ $vas->vasDefinition->name ?? '—' }} <span class="pf-sub">{{ $vas->vasDefinition->code ?? '' }}</span></td>
                                <td class="wrap">{{ $vas->locationStore->name ?? '—' }}</td>
                                <td class="wrap">{{ $vas->vasActivity->name ?? '—' }}</td>
                                <td>{{ $vas->batch_no ?: '—' }}</td>
                                <td class="num-col">{{ (int) $vas->status === 2 && (float) ($vas->total_cost ?? 0) > 0 ? number_format((float) $vas->total_cost, $dec) : '—' }}</td>
                                <td><span class="pf-status {{ $statusClass[(int) $vas->status] ?? '' }}">{{ $statusLabels[(int) $vas->status] ?? 'Unknown' }}</span></td>
                                <td>
                                    <div class="act">
                                        <a class="btn btn-sm btn-outline-secondary btn-sm-icon" href="{{ route('vas.view', $vas->id) }}" title="View"><i class="mdi mdi-eye-outline"></i></a>
                                        @if((int) $vas->status === 1)
                                            <a class="btn btn-sm btn-outline-primary btn-sm-icon" href="{{ route('vas.edit', $vas->id) }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>
                                            <a class="btn btn-sm btn-success btn-sm-icon" href="{{ route('vas.confirm.page', $vas->id) }}" title="Confirm"><i class="mdi mdi-check"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="pf-empty">{{ request('q') ? 'No VAS matches "' . request('q') . '"' : 'No VAS yet' }}</td></tr>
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
