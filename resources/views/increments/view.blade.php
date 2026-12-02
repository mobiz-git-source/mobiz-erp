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

                  
 @if( $increment->status =='Draft')
 <a href="{{ route('payroll.increment.approve', $increment->id) }}" class="btn btn-info btn-sm">
        Approve
 </a>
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
