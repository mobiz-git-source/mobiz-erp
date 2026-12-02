@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .vas-list .pf-table td { white-space: nowrap !important; word-break: normal !important; }
    .vas-list .pf-status { white-space: nowrap; }
    .vas-list .pf-table td.wrap { white-space: normal !important; }
    .vas-list .act { display:flex; gap:4px; justify-content:flex-end; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Pending VAS</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form vas-list">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Waiting to be confirmed. Confirming moves the stock, records the cost and posts the GL.</div>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('vas.list') }}" class="btn btn-sm btn-outline-secondary"><i class="mdi mdi-format-list-bulleted"></i> All VAS</a>
                            <a href="{{ route('vas.create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> New VAS</a>
                        </div>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

                    <form method="get" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:4px;">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:280px;"
                               placeholder="Search VAS no, batch or definition" autocomplete="off">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-magnify"></i> Search</button>
                        @if(request('q'))<a href="{{ route('vas.pending') }}" class="btn btn-sm btn-outline-secondary">Clear</a>@endif
                    </form>

                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:110px;">VAS No</th>
                                <th style="width:110px;">Date</th>
                                <th>Definition</th>
                                <th style="width:140px;">Location</th>
                                <th style="width:130px;">Activity</th>
                                <th>Produces</th>
                                <th style="width:125px;">Status</th>
                                <th style="width:200px; text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($vasList as $vas)
                            <tr>
                                <td><a href="{{ route('vas.view', $vas->id) }}"><strong>{{ $vas->invoice_no }}</strong></a></td>
                                <td>{{ sys_date($vas->vas_date) }}</td>
                                <td class="wrap">{{ $vas->vasDefinition->name ?? '—' }} <span class="pf-sub">{{ $vas->vasDefinition->code ?? '' }}</span></td>
                                <td class="wrap">{{ $vas->locationStore->name ?? '—' }}</td>
                                <td class="wrap">{{ $vas->vasActivity->name ?? '—' }}</td>
                                <td class="wrap pf-sub">
                                    @foreach($vas->producedProducts->where('actual_quantity', '>', 0) as $p)
                                        {{ optional($p->product)->name }} × {{ rtrim(rtrim(number_format((float) $p->actual_quantity, 3, '.', ''), '0'), '.') }}@if(!$loop->last), @endif
                                    @endforeach
                                </td>
                                <td><span class="pf-status s-1">Pending</span></td>
                                <td>
                                    <div class="act">
                                        <a class="btn btn-sm btn-outline-secondary btn-sm-icon" href="{{ route('vas.view', $vas->id) }}" title="View"><i class="mdi mdi-eye-outline"></i></a>
                                        <a class="btn btn-sm btn-outline-primary btn-sm-icon" href="{{ route('vas.edit', $vas->id) }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>
                                        <a class="btn btn-sm btn-success btn-sm-icon" href="{{ route('vas.confirm.page', $vas->id) }}"><i class="mdi mdi-check-circle-outline"></i> Confirm</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="pf-empty">{{ request('q') ? 'No pending VAS matches "' . request('q') . '"' : 'No pending VAS' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    @if(method_exists($vasList, 'links'))<div style="margin-top:12px;">{{ $vasList->links('pagination::bootstrap-4') }}</div>@endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
