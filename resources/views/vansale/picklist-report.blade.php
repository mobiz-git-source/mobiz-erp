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
      <div class="mz-hero"><div><h1>PickList Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                @php
    $currentDate = date('Y-m-d');
@endphp
                         <form class="form-sample"  action="{{url('picklist-report')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row mz-filters">
                     
                     
                    <div class="col-md-3 col-sm-6 col-xs-12">
                    <label>User</label>
<select class="form-control" name="user_id" id="user_id">
                     <option value="0">Select User</option>
                     @foreach($user as $use)
                       <option value="{{$use->id}}">{{$use->name}}</option>
                     @endforeach
                     </select>
                    </div>
                    <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
            <label>From Date</label>
<input type="date" name="from_date" class="form-control" value="{{ request('from_date', $currentDate) }}">
        </div>
        
        <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
            <label>To Date</label>
<input type="date" name="to_date" class="form-control" value="{{ request('to_date', $currentDate) }}">
        </div>

                    <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                    <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Get


</button>
</div>

                    </div></div>
</form>       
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
                          <th>User</th>
                          <th>PickList No</th>
                          <th>Customer</th>
                          <th>Ref No</th>
                          <th>Status</th>
                          <th>Action</th> 
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$res)
                        <tr id="{{$res->id}}">
                        <td class="name">@foreach($res->user as $use){{$use->name}} @endforeach</td>
                        @php
                // (2026-11-23) customers and line status come with the list (controller), not 4 queries per row
                $maxstatus = $res->line_max_status;
                $minstatus = $res->line_max_status;
            @endphp
                            <td class="name">{{$res->invoice_no}}</td>
                            <td class="name">{{ $res->line_customers }}</td>
                            
                            <td class="name">{{$res->sa_reference}}</td>
                            <td>
    @if($maxstatus == 0)
        <label class="btn-sm btn-danger print-size">Canceled</label>
    @elseif($maxstatus == 1 || $minstatus == 1)
        <label class="btn-sm btn-warning print-size">Active</label>
    @else
        <label class="btn-sm btn-success print-size">Confirm</label>
    @endif
</td>
<td>
    <a class="btn-sm btn-minier btn-warning btn-edit print-size" href="picklist/{{$res->id}}/view">View</a>
    <a href="picklist/{{$res->id}}/print" target="_blank" id="" class="btn btn-info btn-minier btn-sm detail-btn pull-left print-size">Print</a>
    <a class="btn-sm btn-minier btn-danger btn-edit print-size" href="picklist/cancel/{{$res->id}}">Cancel</a>
</td>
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
