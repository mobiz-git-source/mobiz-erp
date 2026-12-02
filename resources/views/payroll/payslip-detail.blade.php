@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Payslip Details -  {{ $employee_name }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
                <h4>Payslip Details - <strong>{{ $employee_name }}</strong></h4>

                <div class="table-responsive mt-4">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>S No</th>
                                <th>Component</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php 
                                $total = 0; 
                                $sno = 1; 
                            @endphp

                            {{-- Allowances --}}
                            @foreach($allowances as $allowance)
                                <tr>
                                    <td>{{ $sno++ }}</td>
                                    <td>{{ $allowance->allowanceMaster->name ?? '' }}</td>
                                    <td>{{ number_format($allowance->amount,  $currencyDecimals) }}</td>
                                   @php
            if(optional($allowance->allowanceMaster)->allowance_type === 'Deduction') {
                $total -= $allowance->amount;
            } else {
                $total += $allowance->amount;
            }
        @endphp
                                </tr>
                            @endforeach

                          
                            {{-- Net Total --}}
                            <tr>
                                <td colspan="2" class="text-end"><strong>Net Salary</strong></td>
                                <td><strong>{{ number_format($total,$currencyDecimals) }}</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <a href="{{ route('payroll.index') }}" class="btn btn-sm btn-primary">Back</a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
