@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      @php
        // (2026-11-23) worked out before the header uses it (was set further down: "Undefined variable $hasPending").
        // New is disabled while a calculation is Waiting for Approval.
        $hasPending = $calculations->contains('status', 'Waiting for Approval');
      @endphp
      <div class="mz-hero"><div><h1>Sales Commission</h1></div><div class="mz-right">
        @if($hasPending)
          <span class="mz-hb solid" style="opacity:.55;cursor:not-allowed" title="A calculation is waiting for approval. Approve or reject it first."><i class="mdi mdi-plus"></i> New</span>
        @else
          <a class="mz-hb solid" href="{{ route('sales-commission.create') }}"><i class="mdi mdi-plus"></i> New</a>
        @endif
      </div></div>
      <div class="mz-card">
        <div class="skin-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            
            <div class="text-end">
              
            </div>
          </div>

          {{-- Search --}}
          <form method="GET" action="{{ route('sales-commission.index') }}">
            <div class="row mb-3">
              <div class="col">
                <label for="search">Month or Year:</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                       class="form-control" placeholder="Enter month or year (e.g. May or 2025)">
              </div>
              <div class="col-auto align-self-end">
                <button type="submit" class="btn btn-primary">Search</button>
              </div>
            </div>
          </form>

          {{-- Table --}}
          <div class="table-responsive">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Doc Number</th>
                  <th>Month</th>
                  <th>Year</th>
                  <th style="text-align: right;">Net Total</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($calculations as $row)
                <tr>
                  <td>{{ $row->invoice_no }}</td>
                  <td>{{ $row->month }}</td>
                  <td>{{ $row->year }}</td>
                  <td style="text-align: right;">{{ number_format($row->net_total,$currencyDecimals ?? 2) }}</td>
                  <td>
                    <span class="badge 
                      {{ $row->status == 'Approved' ? 'bg-success' : 
                         ($row->status == 'Rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                      {{ $row->status }}
                    </span>
                  </td>
                  <td>
                   <a href="{{ route('sales-commission.show', $row->id) }}" class="btn btn-info btn-sm btn-equal">View</a>
<a href="{{ route('sales-commission.print', $row->id) }}" target="_blank" class="btn btn-primary btn-sm btn-equal">
    <i class="mdi mdi-printer"></i> Print
</a>


                  </td>
                </tr>
                @empty
                <tr>
                  <td colspan="6" class="text-center">No commission records found.</td>
                </tr>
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
