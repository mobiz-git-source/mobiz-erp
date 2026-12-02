@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van offload requests - pending</h1></div><div class="mz-right"></div></div>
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
                          <th>Request No</th>
                          <th>Request Date</th>
                          <th>Request By</th>
                          <th>Van</th>
                          <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$res)
                        <tr id="{{$res->id}}">
                            <td class="name">{{$res->invoice_no}}</td>
                            <td class="name">{{$res->in_date}}</td>
                            <td class="name">@foreach($res->user as $user){{$user->name}} @endforeach</td>
                            <td class="name"> @foreach($res->van as $van){{$van->name}} @endforeach</td>
                          
                          <td>
                          @if($res->status==1) <label class="badge badge-warning">Pending</label>@elseif($res->status==2)<lable class="badge badge-info">Approved</label>@elseif($res->status==0)<label class="badge badge-danger">Canceled</label>@else <lable class="badge badge-success">Complete</label> @endif</td>
                          </td>
                            <td>
                            <a class="btn btn-minier btn-warning btn-edit" href="pending-offload-request/{{$res->id}}/edit">View</a>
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
