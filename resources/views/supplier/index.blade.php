@extends('layouts.layout')
@section('content')
{{-- (2026-12-04) Suppliers in the Mobiz look: one compact table that fits the page (contact, location and terms each
     in one column), the linked customer (for Party Offset) with a link button, search / paging by DataTables. --}}
@include('partials.mz-style')
@php
    $store = \App\Models\Store::find(Auth::user()->store_id);
    $vatLabel = $store->vat_label ?? 'TRN';
    $linked = $customer->filter(fn ($x) => $x->linkedCustomers->isNotEmpty())->count();
@endphp
<style>
  .sp-kpis { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 700px) { .sp-kpis { grid-template-columns:minmax(0, 1fr); } }
  .sp-card { padding:4px 0 8px; }
  .sp-tbl td { vertical-align:top; }
  .sp-tbl .nm { font-weight:700; color:#111827; }
  .sp-tbl .sub { display:block; font-size:.72rem; color:var(--muted); font-weight:400; margin-top:1px; overflow-wrap:anywhere; }
  .sp-tbl .addr { max-width:240px; }
  .sp-tbl .lk { display:inline-flex; align-items:center; gap:4px; font-size:.76rem; font-weight:600; color:var(--good); }
  .sp-tbl .lk.none { color:var(--muted); font-weight:400; }
  .sp-tbl .act { display:inline-flex; gap:5px; white-space:nowrap; }
  .sp-tbl .act form { margin:0; }
  .sp-card .dataTables_wrapper { padding:0 12px; }
  .sp-card .dataTables_wrapper .row { margin:0; }
  .sp-card .dataTables_filter input, .sp-card .dataTables_length select { border:1px solid #e3e7ef; border-radius:8px; height:30px; padding:0 8px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Suppliers</h1><p>Supplier accounts, payment terms and the customer each one is linked to</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('export-suppliers') }}"><i class="mdi mdi-file-excel-outline"></i> Export</a>
          <a class="mz-hb" href="{{ route('party-offset.create') }}"><i class="mdi mdi-swap-horizontal"></i> Party offset</a>
          <a class="mz-hb solid" href="{{ route('supplier.create') }}"><i class="mdi mdi-plus"></i> New supplier</a>
        </div>
      </div>

      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif

      <div class="sp-kpis">
        <div class="mz-kpi"><span>Suppliers</span><b>{{ $customer->count() }}</b></div>
        <div class="mz-kpi"><span>Linked to a customer</span><b>{{ $linked }}</b><small>can be offset in Party Offset</small></div>
        <div class="mz-kpi"><span>With a credit limit</span><b>{{ $customer->filter(fn ($x) => (float) $x->credit_limit > 0)->count() }}</b></div>
      </div>

      <div class="mz-card sp-card">
        <div class="mz-scroll">
          <table class="mz-tbl sp-tbl" id="value-table">
            <thead>
              <tr>
                <th class="no">#</th>
                <th>Supplier</th>
                <th>Contact</th>
                <th>Location</th>
                <th>Terms</th>
                <th class="n">Credit limit</th>
                <th>Payable account</th>
                <th>Linked customer</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @foreach($customer as $key => $sup)
                @php $lc = $sup->linkedCustomers->first(); @endphp
                <tr id="{{ $sup->id }}">
                  <td class="no">{{ $key + 1 }}</td>
                  <td><span class="nm">{{ $sup->name }}</span>@if($sup->trn)<span class="sub">{{ $vatLabel }} {{ $sup->trn }}</span>@endif</td>
                  <td>{{ $sup->contact_number }}@if($sup->email)<span class="sub">{{ $sup->email }}</span>@endif</td>
                  <td class="addr">{{ trim($sup->country->pluck('name')->implode(', ') . ($sup->province->isNotEmpty() ? ' · ' . $sup->province->pluck('name')->implode(', ') : ''), ' ·') }}@if($sup->address)<span class="sub">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $sup->address), 80) }}</span>@endif</td>
                  <td>{{ $sup->payment_terms }}</td>
                  <td class="n">{{ (float) $sup->credit_limit ? number_format((float) $sup->credit_limit, 2) : '' }}</td>
                  <td>{{ $sup->payble->pluck('name')->implode(', ') }}</td>
                  <td>
                    @if($lc)
                      <span class="lk"><i class="mdi mdi-link-variant"></i> {{ $lc->name }}</span>
                    @else
                      <a class="lk none" href="{{ route('supplier.edit', $sup->id) }}#customer-list" title="Link this supplier to its customer account">Link a customer</a>
                    @endif
                  </td>
                  <td class="n">
                    <span class="act">
                      <a class="mz-btn" href="{{ route('supplier.edit', $sup->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
                      <form action="{{ route('supplier.destroy', $sup->id) }}" method="post" onsubmit="return confirm('Delete supplier {{ addslashes($sup->name) }}?');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <button type="submit" class="mz-btn del" title="Delete"><i class="mdi mdi-delete-outline"></i></button>
                      </form>
                    </span>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
  $(document).ready(function () {
    $('#value-table').DataTable({ pageLength: 25, order: [], autoWidth: false, columnDefs: [{ orderable: false, targets: [8] }] });
  });
</script>
@endsection
