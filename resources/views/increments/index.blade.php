@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Increment List</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('payroll.increment.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                   

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Invoice No</th>
                                    <th>Employee</th>
                                    <th>Joining Date</th>
                                    <th>Effective From</th>
                                    <th class="text-right">Total Amount</th>
                                    <th>Created At</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($increments as $key => $increment)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        
                                         <td>{{ $increment->invoice_no }}</td>
                                        <td>{{ $increment->payroll->name ?? 'N/A' }}</td>
                                        <td>{{ \Carbon\Carbon::parse($increment->joining_date)->format('d-m-Y') }}</td>
                                        <td>{{ sys_date($increment->effective_from_date)}}</td>
                                        <td class="text-right">{{ number_format($increment->total,$currencyDecimals ?? 2) }}</td>
                                       <td>{{ sys_date($increment->created_at) }}</td>
                                         <td>{{ $increment->status }}</td>
                                      <td>
      <a href="{{ route('payroll.increment.view', $increment->id) }}" class="btn btn-info btn-sm">
        View
 </a>
 @if($increment->status === 'Draft')
        <a href="{{ route('payroll.increment.edit', $increment->id) }}" class="btn btn-warning btn-sm">Edit</a>
    @endif
</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">No records found</td>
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
