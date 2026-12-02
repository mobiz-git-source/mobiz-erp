@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day Close</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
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
                          <th>Reference No</th>
                           <th class="text-right">Collection</th>
                           
                            <th>User</th>
                            <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($results))
                        @foreach($results as $key=>$data)
                        <tr id="{{$data->id}}">
                            <td>{{1+$key}}</td>
                             <td class="name">{{$data->in_date}}</td> 
                             <td class="name">{{$data->invoice_no}}</td> 
                              <td class="text-right">{{$data->collection_cash_amount}}</td> 
                           
                            <td class="name"> @foreach($data->user as $user) {{$user->name}}@endforeach</td>
                            <td class="name"> @if($data->approvel==0)<label class="btn btn-danger">Waiting for Approval </label> @else <lable class="btn btn-success"> Approved </label> @endif</td>
                            <td>
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ url('pending-dayclose',$data->id) }}">View</a>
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
