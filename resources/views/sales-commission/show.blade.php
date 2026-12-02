 @extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Commission Details - {{ $commission->month }} {{ $commission->year }}</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('sales-commission.index') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                     
                    
                    <div class="table-responsive">
                       <table class="table table-bordered">
          <thead>
            <tr>
              <th>Sales Executive</th>
              <th>Commission Type</th>
              <th style="text-align: right;">Collection Amount</th>
              <th style="text-align: right;">Commission</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($commission->details as $detail)
            <tr>
              <td>{{ $detail->user->name ?? 'N/A' }}</td>
              <td>{{ $detail->commission_type ?? ($detail->user->commission_type ?? 'N/A') }}</td>
              <td style="text-align: right;">{{ number_format($detail->collection_amount,$currencyDecimals ?? 2) }}</td>
              <td style="text-align: right;">{{ number_format($detail->commission,$currencyDecimals ?? 2) }}</td>
              <td>
                <a href="{{ route('sales-commission.detail', [
                      'user_id' => $detail->user_id,
                      'month' => $commission->month,
                      'year' => $commission->year,
                      'commission_type' => $detail->commission_type ?? ($detail->user->commission_type ?? '')
                    ]) }}" target="_blank" class="btn btn-sm btn-info">
                  Detail
                </a>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
                    </div>
@if(isset($isApprovalPage) && $isApprovalPage)
    <div class="text-start mt-4">
        <form action="{{ route('sales-commission.approve', $commission->id) }}" method="POST" style="display:inline-block; margin-right:10px;">
            @csrf
            @method('PUT')
             <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <button type="submit" class="btn btn-success">Approve</button>
        </form>

        <form action="{{ route('sales-commission.reject', $commission->id) }}" method="POST" style="display:inline-block;">
            @csrf
            @method('PUT')
             <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <button type="submit" class="btn btn-danger">Reject</button>
        </form>
    </div>
@endif

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
            
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection


