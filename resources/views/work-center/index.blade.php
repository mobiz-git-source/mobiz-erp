@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .wcl .act { display:flex; gap:4px; justify-content:flex-end; }
    .wcl .act form { margin:0; }
    .wcl .pf-table td, .wcl .pf-table th { white-space:nowrap; }
    .wcl .tag { display:inline-block; font-size:11px; font-weight:600; padding:2px 8px; border-radius:999px; }
    .wcl .tag.mand { background:#fff7ed; color:#9a3412; border:1px solid #fed7aa; }
    .wcl .tag.opt  { background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; }
    .wcl .tag.yes  { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
    .wcl .muted { color:#94a3b8; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Work Centers</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form wcl">
                    @php $mand = $workCenter->where('by_product_required', 1)->count(); @endphp
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">{{ $workCenter->count() }} work centers · {{ $workCenter->where('status', 1)->count() }} active · {{ $mand }} with mandatory by-product</div>
                        </div>
                        <a href="{{ route('work-center.create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> New work center</a>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="pf-warn" style="margin:0 0 12px;">{{ session('error') }}</div>@endif

                    <div style="margin-bottom:6px;">
                        <input type="search" id="wcSearch" class="form-control form-control-sm" style="width:280px; max-width:100%;" placeholder="Search work center" autocomplete="off">
                    </div>

                    <div style="overflow-x:auto;">
                    <table class="table pf-table" id="wcTable">
                        <thead>
                            <tr>
                                <th style="width:50px;">#</th>
                                <th>Name</th>
                                <th>By-product</th>
                                <th>Packing</th>
                                <th>Qty check</th>
                                <th title="Labour allocation asks each employee's qty (KG)">Labour qty (KG)</th>
                                <th style="text-align:right;">BOMs</th>
                                <th>Status</th>
                                <th style="width:90px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($workCenter as $i => $center)
                            @php
                                $isPack = in_array(strtolower((string) ($center->is_packing ?? '')), ['yes', '1'], true);
                                $boms = (int) ($usage[$center->id] ?? 0);
                            @endphp
                            <tr data-name="{{ strtolower($center->name) }}">
                                <td>{{ $i + 1 }}</td>
                                <td><a href="{{ route('work-center.edit', $center->id) }}" style="font-weight:600;">{{ $center->name }}</a></td>
                                <td>
                                    @if((int) ($center->by_product_required ?? 0) === 1)
                                        <span class="tag mand"><i class="mdi mdi-alert-circle-outline"></i> Mandatory</span>
                                    @else
                                        <span class="tag opt">Optional</span>
                                    @endif
                                </td>
                                <td>@if($isPack)<span class="tag yes">Yes</span>@else<span class="muted">No</span>@endif</td>
                                <td>@if((int) ($center->qty_chk_reqd_in_prod ?? 0) === 1)<span class="tag yes">Yes</span>@else<span class="muted">No</span>@endif</td>
                                <td>@if((int) ($center->labour_qty_required ?? 0) === 1)<span class="tag yes">Required</span>@else<span class="muted">No</span>@endif</td>
                                <td style="text-align:right;">{{ $boms ?: '—' }}</td>
                                <td><span class="pf-status {{ (int) $center->status === 1 ? 's-2' : 's-0' }}">{{ (int) $center->status === 1 ? 'Active' : 'Inactive' }}</span></td>
                                <td>
                                    <div class="act">
                                        <a href="{{ route('work-center.edit', $center->id) }}" class="btn btn-sm btn-outline-primary btn-sm-icon" title="Edit"><i class="mdi mdi-pencil"></i></a>
                                        <form action="{{ route('work-center.destroy', $center->id) }}" method="post"
                                              onsubmit="return confirm('Delete work center {{ addslashes($center->name) }}?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger btn-sm-icon" title="{{ $boms ? 'Used on BOMs — set inactive instead' : 'Delete' }}" {{ ($boms) ? 'disabled' : '' }}><i class="mdi mdi-delete"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="muted" style="text-align:center; padding:20px;">No work centers yet.</td></tr>
                        @endforelse
                        </tbody>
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
document.getElementById('wcSearch').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#wcTable tbody tr[data-name]').forEach(tr => {
        tr.style.display = !q || tr.dataset.name.includes(q) ? '' : 'none';
    });
});
</script>
@endsection
