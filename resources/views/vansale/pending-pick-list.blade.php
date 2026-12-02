@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales PickList Pending</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                         <form class="form-sample"  action="{{url('pick-list-pending')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row">
                     
                     
                    <div class="col-md-3 col-sm-6 col-xs-12">
                    <select class="form-control" name="user_id" id="user_id">
                     <option value="0">Select User</option>
                     @foreach($user as $use)
                       <option value="{{$use->id}}">{{$use->name}}</option>
                     @endforeach
                     </select>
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
                  <form class="form-sample"  action="{{url('sale-to-picklist.store')}}" method="post" >
                  {{csrf_field()}}
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>Invoice No</th>
                          <th>Date</th>
                          <th> Customer code</th>
                          <th> Name </th>
                          <th>So Reference</th> 
                          <!-- <th>Van</th> -->
                           
                         
                          <!-- <th>Action</th> --> 
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$res)
                        <tr id="{{$res->id}}">
                            <td class="name"><input type="checkbox" class="orderCheckbox" name="sales_id[{{ $res->id }}]"  />{{$res->invoice_no}}</td>
                            <td class="name">{{$res->in_date}}</td>
                              <td class="name">@foreach($res->customer as $cust){{$cust->code}} @endforeach</td>
                              <td class="name">@foreach($res->customer as $cust){{$cust->name}} @endforeach</td>
                              <td class="name">{{$res->so_reference}}</td>
                              <!--
                            <td class="name"> @foreach($res->van as $van){{$van->name}} @endforeach</td>
                           
                        
                            <td>
                            <a class="btn btn-minier btn-warning btn-edit" href="vanrsale/{{$res->id}}/view"><i class="fa fa-edit"></i></a>
                            </td> -->
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="2">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
      
                  </div>
                  <div class="row">
                     
                     

              
                      
                 
                     <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                     <div class="submitbutton">
                   
 </div>
                    <button type="submit" class="btn btn-primary mb-2 submit">Create PickList</button>
</form>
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
