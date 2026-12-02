@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Attendance</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>User</th>
                          <th>Date</th>
                          <th>Checkin Time</th>
                          <th>CheckOut Time</th>
                          <th>In Odometer</th>
                          <th>Out Odometer</th>
                          <th>Remarks</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$report)
                        <tr id="{{$report->id}}">
                            <td>{{1+$key}}  </td>
                            <td> @foreach($report->user as $use){{$use->name}}  @endforeach</td>
                            <td>{{$report->in_date}}  </td>
                            <td>{{$report->chek_in_time}}  </td>
                            <td>{{$report->check_out_time}}  </td>
                            <td>{{$report->check_in_odometer}}  </td>
                            <td>{{$report->check_out_odo_meter}}  </td>
                            <td>{{$report->reference}}  </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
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
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>
@endsection
