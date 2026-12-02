@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Final Settlement</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('final-settlement.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif

          <div class="table-responsive mt-4">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>No</th>
                   <th>Reference No</th>
                  <th>Employee</th>
                  <th>Type</th>
                  <th>Resign Date</th>
                  <th>Last Working</th>
                  <th class="text-right">Total</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($finalSettlements as $key => $item)
                <tr>
                  <td>{{ $key + 1 }}</td>
                  <td>{{ $item->invoice_no }}</td>
                  <td>{{ $item->payroll->name ?? 'N/A' }}</td>
                  <td>{{ $item->type }}</td>
                  <td>{{ \Carbon\Carbon::parse($item->resign_date)->format('d-m-Y') }}</td>
                  <td>{{ \Carbon\Carbon::parse($item->last_working_date)->format('d-m-Y') }}</td>
                  <td class="text-right">{{ number_format($item->total_amount, $currencyDecimals ?? 2) }}</td>
                  <td>
@if($item->status === 'Draft')                      
<label class="btn btn-danger btn-sm">Draft</label>
                    @else
                      <label class="btn btn-success btn-sm">Confirmed</label>
                    @endif
                  </td>
                  <td>
                  @if($item->status === 'Draft')                      
                      <a href="{{ route('final-settlement.confirm-view', $item->id) }}" class="btn btn-sm btn-primary">Confirm</a>
                    @else
                      <a href="{{ route('final-settlement.print', $item->id) }}" target="_blank" class="btn btn-sm btn-secondary">
                        <i class="mdi mdi-printer"></i> Print
                      </a>
                    @endif
                  </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center">No records found.</td></tr>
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
$(document).ready(function () {
  $('#value-table').DataTable();
});
</script>
@endsection
