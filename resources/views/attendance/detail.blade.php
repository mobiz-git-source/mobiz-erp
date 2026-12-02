@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    table tbody tr td {
        padding: 2px 4px !important; /* Reduce padding and add !important to override */
        line-height: 1.5 !important;   /* Adjust line-height to reduce spacing */
    }

    table tbody tr {
        margin: 0 !important; /* Ensure no margin is applied */
    }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Attendance Detail</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     

                       <h4>Employee: {{ $employee->name }} | From: {{ $from }} To: {{ $to }}</h4>
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                
                 <table class="table table-bordered mt-3">
    <thead>
        <tr>
            <th>Date</th>
            <th>In Time</th>
            <th>Out Time</th>
             <th  style="text-align: right;">Shift</th>
            <th  style="text-align: right;">Total Hours</th>
            
             <th  style="text-align: right;">Rounded Hours</th>
            <th  style="text-align: right;">Normal Hours</th>
            <th  style="text-align: right;">OT Hours</th>
             <th  style="text-align: right;">Monthly Salary</th>
              <th  style="text-align: right;">OT Rate</th>
               <th  style="text-align: right;">OT Amount</th>
                <th  style="text-align: right;">Normal Amount</th>
            <th  style="text-align: right;">Net Amount</th>
            <th>Confirmed?</th>
             <th>Remarks?</th>
        </tr>
    </thead>
    <tbody>
        @php
    use Carbon\Carbon;
      $totalRoundedHours = 0;
    $totalNormalHours = 0;
    $totalOtHours = 0;
     $totalOTAmount = 0;
      $totalNormalAmount = 0;
    $totalNetAmount = 0; 
@endphp
        @foreach($records as $row)
            <tr @if($row->is_holiday == 1) style="background-color: #f8d7da;" @endif>
                 @php
        $inDateTime = Carbon::parse($row->date . ' ' . $row->in_time);
        $outDateTime = Carbon::parse($row->date . ' ' . $row->out_time);

        // Handle if out_time is less than in_time (crossing midnight)
        if ($outDateTime->lessThan($inDateTime)) {
            $outDateTime->addDay();
        }

        $totalRoundedHours += $row->rounded_hours;
        $totalNormalHours += $row->normal_hours;
        $totalOtHours += $row->ot_hours;
        $totalOTAmount += $row->ot_amount;
        $totalNormalAmount += $row->normal_amount;
        $totalNetAmount += $row->net_amount;

    @endphp

                <td>{{ $row->date }}</td>
                  <td>{{ $inDateTime->format('Y-m-d H:i') }}</td>
                <td>{{ $outDateTime->format('Y-m-d H:i') }}</td>
                 <td  style="text-align: right;">{{ $row->shift }}</td>
                <td  style="text-align: right;">{{ $row->total_hours }}</td>
                 <td  style="text-align: right;">{{ $row->rounded_hours }}</td>
                  <td  style="text-align: right;">{{ $row->normal_hours }}</td>
                <td  style="text-align: right;">{{ $row->ot_hours }}</td>
                  <td  style="text-align: right;">{{ $row->monthly_salary }}</td>
                    <td  style="text-align: right;">{{ $row->ot_rate }}</td>
                      <td  style="text-align: right;">{{ $row->ot_amount }}</td>
                        <td  style="text-align: right;">{{ $row->normal_amount }}</td>
                <td  style="text-align: right;">{{ $row->net_amount }}</td>
                <td>{{ $row->confirmation_status ? 'Yes' : 'No' }}</td>
                 <!-- <td  style="text-align: right;">{{ $row->calculated_remarks ?? $row->remarks }}</td> -->
                  <td style="text-align: left;">
    {{ isset($row->calculated_remarks) && !empty($row->calculated_remarks) ? $row->calculated_remarks : $row->remarks }}
</td>
            </tr>
        @endforeach
        <tr style="font-weight: bold; background-color: #f0f0f0;">
    <td colspan="5">Total</td>
    <td  style="text-align: right;">{{ $totalRoundedHours }}</td>
    <td  style="text-align: right;">{{ $totalNormalHours }}</td>
    <td  style="text-align: right;">{{ $totalOtHours }}</td>
    <td></td>
    <td></td>
    <td  style="text-align: right;">{{ $totalOTAmount }}</td>
    <td  style="text-align: right;">{{ $totalNormalAmount }}</td>
    <td  style="text-align: right;">{{ number_format($totalNetAmount, $currencyDecimals) }}</td>
    <td></td>
</tr>
    </tbody>
</table>
      
                  </div>

            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
$('value-table').DataTable({
order:[[0,'desc']
});
} );
</script>
@endsection
