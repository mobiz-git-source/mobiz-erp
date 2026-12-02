@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <h4 class="card-title">Delivery Loading Pending</h4>
                    </div>
       
                       
                   
                </div>
                         <form class="form-sample"  action="{{url('delivery-loading-pending')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row">
                     
                     
                    <div class="col-md-3 col-sm-6 col-xs-12">
                    <select class="form-control" name="driver_id" id="driver_id">
                     <option value="0">Select Driver</option>
                     @foreach($driver as $use)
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
                
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>Driver</th>
                          <th>PickList No</th>
                          <th>Action</th> 
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$res)
                        <tr id="{{$res->id}}">
                        <td class="name">@foreach($res->driver as $drive){{$drive->name}} @endforeach</td>
                            <td class="name">{{$res->invoice_no}}</td>
                            <td>
                            <a class="btn btn-minier btn-warning btn-edit" href="delivery/{{$res->id}}/loading">Loading Completed</a>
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
