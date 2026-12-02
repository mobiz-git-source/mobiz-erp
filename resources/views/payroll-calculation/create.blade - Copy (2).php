@extends('layouts.layout')

@section('content')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>

<div class="main-panel">
  <div class="content-wrapper">
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">

          <div class="row mb-3">
            <div class="col-md-6">
              <h4 class="card-title">Create Payroll Calculation</h4>
            </div>
            <div class="col-md-6 text-end">
              <a href="{{ url('payroll-calculation-index') }}" class="backicon"><i class="mdi mdi-backburger"></i></a>
            </div>
          </div>

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          @if(session('error'))
            <div class="alert alert-danger">
              {{ session('error') }}
            </div>
          @endif

          {{-- Month/Year Selection --}}
          <div class="row mb-3">
            <div class="col-md-3">
              <label class="form-label required">Month</label>
              <input type="text" name="month" value="{{ $month }}" class="form-control" readonly>
            </div>

            <div class="col-md-3">
              <label class="form-label required">Year</label>
              <input type="number" name="year" value="{{ $year }}" class="form-control" readonly>
            </div>

            <div class="col-md-3 align-self-end">
              <button type="button" class="btn btn-success" id="showCalculation">Calculate</button>
            </div>
          </div>

          {{-- Main Form --}}
          <form action="{{ route('payroll-calculation.store') }}" method="POST">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <input type="hidden" name="year" value="{{ $year }}">

            <div class="table-responsive" id="calculationSection" style="display: none;">
             @foreach ($payrolls as $index => $payroll)
@php
    // Basic defaults
    $basic = 0;
    $allowance = 0;
    $deduction = 0;
    $otAmount = 0;
    $employeeName = $payroll->name;

    // Salary object (may be null)
    $salary = $payroll->salary->first();

    // Days in month (must be > 0)
    $daysInMonth = max(1, \Carbon\Carbon::createFromFormat('F Y', $month . ' ' . $year)->daysInMonth);

    // Hours per day (must be > 0, default to 8)
    $hoursPerDay = ($salary && $salary->no_of_hours && $salary->no_of_hours > 0) ? $salary->no_of_hours : 8;

    // Per day & per hour rates
    $perDay = ($salary && $daysInMonth > 0) ? ($salary->basic_amount / $daysInMonth) : 0;
    $perHour = ($hoursPerDay > 0) ? ($perDay / $hoursPerDay) : 0;

    // Attendance data
    $worked = (float) DB::table('employee_in_and_out_final')
        ->where('payroll_id', $payroll->id)
        ->whereBetween('date', [$fromDate, $toDate])
        ->select(DB::raw('COALESCE(SUM(rounded_hours - ot_hours),0) as total_worked_hours'))
        ->value('total_worked_hours');

    $otHours = (float) DB::table('employee_in_and_out_final')
        ->where('payroll_id', $payroll->id)
        ->whereBetween('date', [$fromDate, $toDate])
        ->sum('ot_hours');

    $halfDayThreshold = $hoursPerDay / 2;
    $halfDays = (int) DB::table('employee_in_and_out_final')
        ->where('payroll_id', $payroll->id)
        ->whereBetween('date', [$fromDate, $toDate])
        ->whereRaw('(rounded_hours - ot_hours) >= ? AND (rounded_hours - ot_hours) < ?', [$halfDayThreshold, $hoursPerDay])
        ->count();

    // Leave days for non-biometric employees
    $leaveDays = 0;
    if (!($payroll->biometric_applicable === 'Yes' && isset($workedHours[$payroll->id]))) {
        $leaveDays = $payroll->leaves->filter(function($leave) use ($month, $year) {
            $from = \Carbon\Carbon::parse($leave->from_date);
            return $leave->status === 'Approved' && $from->format('F') === $month && $from->year == $year;
        })->sum(function ($leave) { 
            $fraction = $leave->leaveType?->leave_fraction ?? 1;
            return (\Carbon\Carbon::parse($leave->from_date)->diffInDays(\Carbon\Carbon::parse($leave->to_date)) + 1) * $fraction;
        });
    }

    // Salary calculation
    if ($payroll->biometric_applicable === 'Yes' && isset($workedHours[$payroll->id])) {
        $totalMonthlyHours = $daysInMonth * $hoursPerDay;
        $workedFromVar = $workedHours[$payroll->id] ?? $worked;
        $ratio = ($totalMonthlyHours > 0) ? ($workedFromVar / $totalMonthlyHours) : 0;
        $basic = round(($salary->basic_amount * $ratio), 2);
        $perDay = $daysInMonth > 0 ? ($basic / $daysInMonth) : 0;
        $perHour = $hoursPerDay > 0 ? ($perDay / $hoursPerDay) : 0;
        $workingDays = $daysInMonth - ($totalCountHoldays ?? 0);
        $basic = round($perDay * $workingDays, 2);
    } else {
        $workingDays = $daysInMonth - $leaveDays - ($totalCountHoldays ?? 0);
        $basic = round($perDay * $workingDays, 2);
    }

    // Deductions and OT
    $deduction = ($leaveDays * $perDay) + ($halfDays * ($perDay / 2));
    $otAmount = round($otHours * $perHour, 2);

    // Final salary
    $totalSalary = round($basic - $deduction + $otAmount, 2);
@endphp

<h5 class="mt-4">
    {{ $employeeName }} |
    Days In Month: {{ $daysInMonth }} |
    Leave Days: {{ $leaveDays }} |
    Holidays: {{ $totalCountHoldays ?? 0 }} |
    Final Working Days: {{ $workingDays }} |
    Per Day: {{ number_format($perDay,2) }} |
    Per Hour: {{ number_format($perHour,2) }} |
    Half Days: {{ $halfDays }} |
    OT Hours: {{ $otHours }} |
    Basic: {{ number_format($basic,2) }} |
    Deductions: {{ number_format($deduction,2) }} |
    OT Amount: {{ number_format($otAmount,2) }} |
    Total: {{ number_format($totalSalary,2) }}
</h5>


                <table class="table table-bordered" style="table-layout: fixed; width: 100%;">
                  <thead>
                    <tr>
                     <th style="width: 40%;">Employee</th>
      <th style="width: 20%;">Component Type</th>
      <th style="width: 20%;">Component Name</th>
      <th style="width: 20%;" class="text-end">Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    {{-- Basic --}}
                    @if ($salary)
                      <tr>
                        <td>{{ $employeeName }}</td>
                        <td>Basic</td>
                        <td>Basic Pay</td>
                        <td class="text-end">{{ number_format($basic, 2) }}</td>
                      </tr>
                    @endif

                    {{-- Allowances --}}
                    @foreach ($payroll->allowances as $row)
                      @php
                        $perDayA = $row ? ($row->amount / $daysInMonth) : 0;
                        $workingDays = $daysInMonth - $leaveDays;
                        $basicA = round($perDayA * $workingDays, 2);
                        $type = $row->allowanceMaster->allowance_type ?? '';
                        if ($type === 'Allowance') {
                          $allowance += $basicA;
                        }
                      @endphp
                       @if ($basicA > 0)
                      <tr>
                        <td>{{ $employeeName }}</td>
                        <td>{{ $type }}</td>
                        <td class="text-truncate" style="overflow: hidden;">{{ $row->allowanceMaster->name ?? '' }}</td>
                        <td class="text-end">{{ number_format($basicA, 2) }}</td>
                      </tr>
                      @endif
                    @endforeach

                      {{-- One Time Allowances --}}
                    @foreach ($payroll->onetimeallowances as $row)
                      @php
                        $type = $row->allowanceMaster->allowance_type ?? '';
                        if ($type === 'Allowance') {
                          $allowance += $row->amount;
                        }
                      
                      @endphp
                       @if ($row->amount > 0)
                      <tr>
                        <td>{{ $employeeName }}</td>
                        <td>{{ $type }}</td>
                        <td class="text-truncate" style="overflow: hidden;">{{ $row->allowanceMaster->name ?? '' }}</td>
                        <td class="text-end">{{ number_format($row->amount, 2) }}</td>
                      </tr>
                      @endif
                    @endforeach

                    {{-- Deductions --}}
                    @foreach ($payroll->deduction as $row)
                      @php
                        $type = $row->allowanceMaster->allowance_type ?? 'Deduction';
                        $deduction += $row->amount;
                      @endphp
                      @if ($row->amount > 0)
                      <tr>
                        <td>{{ $employeeName }}</td>
                        <td>{{ $type }}</td>
                        <td class="text-truncate" style="overflow: hidden;">{{ $row->allowanceMaster->name ?? '' }}</td>
                        <td class="text-end">-{{ number_format($row->amount, 2) }}</td>
                      </tr>
                      @endif
                    @endforeach
                    @php
    $commission = $commissions[$payroll->salesman_id] ?? 0;
    $allowance += $commission;
@endphp
@if ($commission > 0)
  <tr>
    <td>{{ $employeeName }}</td>
    <td>Allowance</td>
    <td>Sales Commission</td>
    <td class="text-end">{{ number_format($commission, 2) }}</td>
  </tr>
@endif
                  </tbody>
                  <tfoot>
                    <tr style="font-weight: bold; background: #f0f0f0;">
                      <td colspan="3" class="text-end">Net Pay for {{ $employeeName }}</td>
                      <td class="text-end">
                        @php $netPay = $basic + $allowance - $deduction; @endphp
                        {{ number_format($netPay, 2) }}
                      </td>
                    </tr>
                  </tfoot>
                </table>
                   {{-- Hidden inputs for controller --}}
            <input type="hidden" name="payrolls[{{ $index }}][employee_name]" value="{{ $employeeName }}">
            <input type="hidden" name="payrolls[{{ $index }}][employee_id]" value="{{ $payroll->id }}">
            <input type="hidden" name="payrolls[{{ $index }}][basic]" value="{{ $basic }}">
            <input type="hidden" name="payrolls[{{ $index }}][allowance]" value="{{ $allowance }}">
            <input type="hidden" name="payrolls[{{ $index }}][deduction]" value="{{ $deduction }}">
            <input type="hidden" name="payrolls[{{ $index }}][commission]" value="{{ $commission }}">
            <input type="hidden" name="payrolls[{{ $index }}][total]" value="{{ $netPay }}">
              @endforeach

              <button type="submit" class="btn btn-primary mt-3">Approve</button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>


<!-- JS Section -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  document.getElementById('showCalculation').addEventListener('click', function () {
    document.getElementById('calculationSection').style.display = 'block';
    this.style.display = 'none'; // Optional: hide button after showing
  });
</script>

@endsection
