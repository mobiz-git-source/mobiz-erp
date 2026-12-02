@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Commission Approval</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          

          @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          <div class="table-responsive">
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Doc No</th>
                  <th>Month</th>
                  <th>Year</th>
                  <th class="text-right">Net Total</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead> 
              <tbody>
                @forelse($records as $row)
                <tr>
                  <td>{{ $row->invoice_no }}</td>
                  <td>{{ $row->month }}</td>
                  <td>{{ $row->year }}</td>
                  <td class="text-right">{{ number_format($row->net_total,$currencyDecimals ?? 2) }}</td>
                  <td><span class="badge bg-warning text-dark">{{ $row->status }}</span></td>
                  <td>
<a href="{{ route('sales-commission.show', ['id' => $row->id, 'approval' => true]) }}" 
   class="btn btn-info btn-sm">
   View
</a>
                    <!-- <form action="{{ route('sales-commission.approve', $row->id) }}" method="POST" style="display:inline;">
                      @csrf
                      @method('PUT')
                      <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <form action="{{ route('sales-commission.reject', $row->id) }}" method="POST" style="display:inline;">
                      @csrf
                      @method('PUT')
                      <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                    </form> -->
                  </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center">No pending approvals.</td></tr>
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
