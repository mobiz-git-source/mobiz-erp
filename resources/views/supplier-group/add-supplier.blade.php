@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@supplierGroup_addSupplierView --}}
@include('partials.mz-style')
<style>
  .sga .add { display:flex; gap:10px; align-items:flex-end; padding:14px 16px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .sga .add > div { flex:1; min-width:260px; max-width:520px; }
  .sga label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .sga .select2-container { width:100% !important; }
  .sga .select2-container .select2-selection--single { height:38px !important; border:1px solid var(--line) !important; border-radius:8px !important; display:flex; align-items:center; }
  .sga .select2-container .select2-selection--single .select2-selection__arrow { height:36px !important; }
  .sga .rm { width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; background:#fff; color:#64748b; cursor:pointer; }
  .sga .rm:hover { color:var(--bad); border-color:#f3d3d3; background:var(--bad-soft); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz sga">
      <div class="mz-hero">
        <div><h1>{{ $supplierGroup->name }}</h1><p>Supplier group · {{ count($supplierGroup->suppliers) }} {{ count($supplierGroup->suppliers) == 1 ? 'supplier' : 'suppliers' }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('supplier-group.index')])</div>
      </div>
      @foreach(['success' => 'ok', 'info' => 'info', 'error' => 'err'] as $k => $cls)
        @if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif
      @endforeach
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <form class="add" action="{{ route('supplier-group.store-supplier', $supplierGroup->id) }}" method="POST">
          @csrf
          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
          <div><label class="fl" for="supplier_id">Add a supplier</label>
            <select name="supplier_id" id="supplier_id" class="searchable-dropdown" required>
              <option value="">Select a supplier</option>
              @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
            </select></div>
          <button type="submit" class="mz-btn" style="height:38px;padding:0 16px"><i class="mdi mdi-plus"></i> Add to group</button>
        </form>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th style="width:46px">#</th><th>Supplier</th><th>Email</th><th>Phone</th><th style="width:1%"></th></tr></thead>
            <tbody>
              @forelse($supplierGroup->suppliers as $i => $s)
                <tr>
                  <td style="color:var(--muted)">{{ $i + 1 }}</td><td>{{ $s->name }}</td><td>{{ $s->email ?: '–' }}</td><td>{{ $s->phone ?: '–' }}</td>
                  <td>
                    <form action="{{ route('supplier-group.remove-supplier', [$supplierGroup->id, $s->id]) }}" method="POST" onsubmit="return confirm('Remove {{ addslashes($s->name) }} from this group?')">
                      @csrf @method('DELETE')
                      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                      <button type="submit" class="rm" title="Remove from group"><i class="mdi mdi-close"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:18px">No suppliers in this group yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script>
$(function () { if ($.fn.select2) $('.searchable-dropdown').select2({ placeholder: 'Select a supplier', allowClear: true, width: '100%' }); });
</script>
@endsection
