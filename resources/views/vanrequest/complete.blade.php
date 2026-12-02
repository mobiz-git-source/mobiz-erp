@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Van stock requests - confirm</h1></div><div class="mz-right"></div></div>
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
                           <th>Approved Date</th>
                          <th>Approved By</th>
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
                            <td class="name">{{$res->approved_date}}</td>
                            <td class="name">@foreach($res->approveduser as $approved){{$approved->name}} @endforeach</td>
                            <td class="name"> @foreach($res->van as $van){{$van->name}} @endforeach</td>
                          
                          <td>
                          <label class="badge badge-info">Approve</label></td>
                          </td>
                            <td>
                            <a class="btn btn-minier btn-warning btn-edit" href="vanrequest/{{$res->id}}/view"><i class="mdi mdi-play"></i></a>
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
