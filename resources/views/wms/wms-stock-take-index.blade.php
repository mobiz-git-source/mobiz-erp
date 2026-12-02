@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav')
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <h4 class="card-title">WMS Stock Take</h4>
                    </div>
                      <div class="col-6 col-md-6 col-sm-6 col-xs-12  heading" style="text-align:end;">
                    <a href="{{ url('wms-stock-take-create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
                    </div>
                </div>
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
   @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Date</th>
                          <th>Warehouse</th>
                          <th>Stock Take No</th>
                          <th>User</th>
                         <th>Stock Take Status</th>
                         <th>Adjustment Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if($stockTake)
                        @foreach($stockTake as $key=>$data)
                        <tr id="{{$data->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$data->in_date}}</td> 
                             <td class="name"> @foreach($data->warehouse as $warehouse) {{$warehouse->name}}@endforeach</td>
                             <td class="name">{{$data->invoice_no}}</td> 
                            <td class="name"> @foreach($data->user as $user) {{$user->name}}@endforeach</td>
                              <td class="name">{{$data->status}}</td> 
                               <td> @if($data->adjusted_status==0) <label class="btn btn-danger">Pending</label>@else<lable class="btn btn-success">Adjusted</label> @endif</td>
                              
                            <td>
                              @if($data->status == 'Pending')
                                <a class="btn btn-minier btn-info btn-info" href="{{ url('wms-stock-add-stock',$data->id) }}">Edit</a>
                               <a class="btn btn-minier btn-success" href="{{ url('wms-stock-take-complete', $data->id) }}">Complete</a>
                                @endif
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ url('wms-stock-take-view',$data->id) }}">View</a>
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
} );
</script>
@endsection
