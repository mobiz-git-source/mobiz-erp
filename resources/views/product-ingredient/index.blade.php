@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@include('production.partials.pf-style')
<style>
    .ingl .pf-table td.clip { white-space:nowrap !important; overflow:hidden; text-overflow:ellipsis; max-width:0; }
    .ingl .pf-table td.ar { direction:rtl; text-align:right; }
    .ingl .act { display:flex; gap:4px; justify-content:flex-end; }
    .ingl .act form { margin:0; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Product Ingredients</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body prod-form ingl">
                    <div class="pf-toolbar">
                        <div>
                            
                            <div class="pf-sub">Label data of finished products — {{ $covered }} of {{ $finished }} finished products have ingredients.</div>
                            @if($duplicates)<div class="pf-sub" style="color:#be123c; font-weight:600;"><i class="mdi mdi-alert-outline"></i> {{ $duplicates }} product{{ $duplicates === 1 ? ' has' : 's have' }} more than one record — edit or delete the extra ones (marked below).</div>@endif
                        </div>
                        <a href="{{ route('product-ingredients.create') }}" class="btn btn-sm btn-primary"><i class="mdi mdi-plus"></i> Add ingredients</a>
                    </div>

                    @if(session('success'))<div class="pf-ok" style="margin:0 0 12px;">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
                    @if(session('info'))<div class="pf-warn" style="margin:0 0 12px;">{{ session('info') }}</div>@endif

                    <form method="get" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:4px;">
                        <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width:320px;"
                               placeholder="Search product, code, ingredient or net weight" autocomplete="off">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="mdi mdi-magnify"></i> Search</button>
                        @if($search !== '')<a href="{{ route('product-ingredients.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>@endif
                    </form>

                    <table class="table pf-table">
                        <thead>
                            <tr>
                                <th style="width:50px;">#</th>
                                <th style="width:24%;">Product</th>
                                <th>Ingredients (EN)</th>
                                <th>Ingredients (AR)</th>
                                <th style="width:120px;">Net weight</th>
                                <th style="width:100px; text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($ingredients as $ing)
                            <tr>
                                <td style="color:var(--pf-muted);">{{ $ingredients->firstItem() + $loop->index }}</td>
                                <td><strong>{{ $ing->product->name ?? '—' }}</strong>@if(!empty($ing->product->code))<div class="pf-sub">{{ $ing->product->code }}</div>@endif
                                    @if(($dupCounts[$ing->product_id] ?? 1) > 1)<div><span class="pf-status s-0" style="padding:1px 8px;">{{ $dupCounts[$ing->product_id] }} records — fix</span> <span class="pf-sub">#{{ $ing->id }}</span></div>@endif</td>
                                <td class="clip" title="{{ $ing->ingredient_name_en }}">{{ $ing->ingredient_name_en }}</td>
                                <td class="clip ar" title="{{ $ing->ingredient_name_ar }}">{{ $ing->ingredient_name_ar }}</td>
                                <td>{{ $ing->net_weight ?: '—' }}</td>
                                <td>
                                    <div class="act">
                                        <a href="{{ route('product-ingredients.edit', $ing->id) }}" class="btn btn-sm btn-outline-primary btn-sm-icon" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>
                                        <form action="{{ route('product-ingredients.destroy', $ing->id) }}" method="POST"
                                              onsubmit="return confirm('Delete the ingredients of {{ addslashes($ing->product->name ?? 'this product') }}? Its labels will print without them.');">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger btn-sm-icon" title="Delete"><i class="mdi mdi-delete-outline"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="pf-empty">{{ $search !== '' ? 'Nothing matches "' . $search . '"' : 'No ingredients yet' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    <div style="margin-top:12px;">{{ $ingredients->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
