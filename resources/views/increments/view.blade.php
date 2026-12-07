@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Increment Details - {{ $increment->payroll->name ?? 'N/A' }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    
                    <p><strong>Joining Date:</strong> {{ \Carbon\Carbon::parse($increment->joining_date)->format('d-m-Y') }}</p>
                    <p><strong>Effective From:</strong> {{ sys_date($increment->effective_from_date)}}</p>
                    <p><strong>Total Increment Amount:</strong> {{ number_format($increment->total, $currencyDecimals) }}</p>

                  
                    <p><strong>Status:</strong> {{ $increment->status }}{{ $increment->status === 'Approved' && $increment->approved_at ? ' on ' . sys_date($increment->approved_at) : '' }}</p>
 @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
 @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
 @if( $increment->status =='Draft')
 <a href="{{ route('payroll.increment.approve', $increment->id) }}" class="btn btn-info btn-sm">
        Approve
 </a>
 <a href="{{ route('payroll.increment.edit', $increment->id) }}" class="btn btn-warning btn-sm">Edit</a>
 {{-- (2026-12-07) cancel a draft --}}
 <form method="post" action="{{ route('payroll.increment.cancel', $increment->id) }}" style="display:inline" onsubmit="return confirm('Cancel increment {{ $increment->invoice_no }}? It stays in the list as Cancelled.')">@csrf
   <button type="submit" class="btn btn-outline-danger btn-sm">Cancel increment</button></form>
 @elseif($increment->status === 'Approved' && $undoBlocker)
 <p class="text-muted" style="font-size:.85rem"><i class="mdi mdi-lock-outline"></i> {{ $undoBlocker }}</p>
 @elseif($increment->status === 'Approved')
 {{-- (2026-12-07) wrong date or amount after approval: undo it (salary restored, back to Draft), correct, approve again --}}
 <form method="post" action="{{ route('payroll.increment.undo', $increment->id) }}" style="display:inline" onsubmit="return confirm('Undo the approval of {{ $increment->invoice_no }}?\n\nThe salary goes back to what it was before, its arrears (if any) are removed, and the increment becomes a Draft you can edit (date, amounts) and approve again, or cancel.\n\nNot possible once a payroll has been calculated with the new salary.')">@csrf
   <button type="submit" class="btn btn-outline-warning btn-sm"><i class="mdi mdi-undo"></i> Undo approval (to correct the date or amounts)</button></form>
 @endif
   <hr>
                    <h5>Component Breakdown</h5>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Component</th>
                                <th>Old Amount</th>
                                <th>New Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($details as $detail)
                                <tr>
                                    <td>{{ ucfirst($detail->type) }}</td>
                                    <td>
                                        @php
                                            if ($detail->type === 'basic') {
                                                echo 'Basic';
                                            } else {
                                                $component = \App\Models\AllowanceMaster::find($detail->component_id);
                                                echo $component->name ?? 'N/A';
                                            }
                                        @endphp
                                    </td>
                                    <td>{{ number_format($detail->old_amount,$currencyDecimals) }}</td>
                                    <td>{{ number_format($detail->new_amount, $currencyDecimals) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <a href="{{ route('increment.index') }}" class="btn btn-secondary mt-3">Back</a>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
