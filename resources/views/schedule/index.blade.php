

@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Schedule</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                         <form class="form-sample"  action="{{url('schedule')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row">
                     
                     
                    <div class="col-md-3 col-sm-6 col-xs-12">
                    <select class="form-control" name="user_id" id="user_id">
                    <option>Select User</option>
                    @foreach($user as $use)
                      <option value="{{$use->id}}">{{$use->name}}</option>
                    @endforeach
                    </select>
                    </div>
                      <div class="col-md-4 col-sm-6 col-xs-12 mt-2">
                      <select class="form-control" name="route_id" id="route_id">
                    <option>Select Route</option>
                    @foreach($route as $rout)
                      <option value="{{$rout->id}}">{{$rout->code}} {{$rout->name}}</option>
                    @endforeach
                    </select>
                    </div>

                    <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>

                    </div></div>
</form>  






@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
<form class="form-sample"  action="{{url('schedule.store')}}" method="post" >
{{csrf_field()}}
                           <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                 <input type="hidden" value="{{$route_id}}" name="route_id">
                 <input type="hidden" value="{{$user_id}}" name="user_id">
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
              
                          <th>Shop</th>
                          <th>1<sup>st</sup> Week</th>
                          <th>2<sup>nd</sup> Week</th>
                          <th>3<sup>rd</sup> Week</th>
                          <th>4<sup>th</sup> Week</th>
                          <th>5<sup>th</sup> Week</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($schedule))
                        @foreach($schedule as $key=>$cust)
                        <tr id="{{$cust->id}}">
                   
                            <td> @if($cust->customer) @foreach($cust->customer as $custom) {{$custom->name}} @endforeach  @else
        No Customers Found
    @endif</td>
                            <td class="week">
                            <?php
                        $isChecked = true; ?>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][sun]"  {{$cust->week1_sun}}> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][mon]" {{$cust->week1_mon}}> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][tue]" {{$cust->week1_tue}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][wed]" {{$cust->week1_wed}}> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][thu]" {{$cust->week1_thu}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][fri]" {{$cust->week1_fri}}> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week1][sat]" {{$cust->week1_sat}}> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][sun]" {{$cust->week2_sun}}> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][mon]" {{$cust->week2_mon}}> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][tue]" {{$cust->week2_tue}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][wed]" {{$cust->week2_wed}}> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][thu]" {{$cust->week2_thu}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][fri]" {{$cust->week2_fri}}> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week2][sat]" {{$cust->week2_sat}}> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][sun]" {{$cust->week3_sun}}> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][mon]" {{$cust->week3_mon}}> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][tue]" {{$cust->week3_tue}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][wed]" {{$cust->week3_wed}}> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][thu]" {{$cust->week3_thu}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][fri]" {{$cust->week3_fri}}> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week3][sat]" {{$cust->week3_sat}}> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][sun]" {{$cust->week4_sun}}> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][mon]" {{$cust->week4_mon}}> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][tue]" {{$cust->week4_tue}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][wed]" {{$cust->week4_wed}}> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][thu]" {{$cust->week4_thu}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][fri]" {{$cust->week4_fri}}> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week4][sat]" {{$cust->week4_sat}}> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][sun]" {{$cust->week5_sun}}> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][mon]" {{$cust->week5_mon}}> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][tue]" {{$cust->week5_tue}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][wed]" {{$cust->week5_wed}}> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][thu]" {{$cust->week5_thu}}> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][fri]" {{$cust->week5_fri}}> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->customer_id }}][week5][sat]" {{$cust->week5_sat}}> S</label>
                    </td>
                      </tr>
                        @endforeach
                        @endif
                        @if(count($customer))
                        @foreach($customer as $key=>$cust)
                     
                        <tr id="{{$cust->id}}">
                    
                            <td>{{$cust->name}}</td>
                            <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][sun]" > S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][mon]"> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][tue]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][wed]"> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][thu]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][fri]"> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week1][sat]"> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][sun]"> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][mon]"> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][tue]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][wed]"> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][thu]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][fri]"> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week2][sat]"> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][sun]"> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][mon]"> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][tue]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][wed]"> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][thu]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][fri]"> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week3][sat]"> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][sun]"> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][mon]"> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][tue]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][wed]"> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][thu]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][fri]"> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week4][sat]"> S</label>
                    </td>
                    <td class="week">
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][sun]"> S</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][mon]"> M</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][tue]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][wed]"> W</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][thu]"> T</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][fri]"> F</label>
                        <label><input type="checkbox" name="shops[{{ $cust->id }}][week5][sat]"> S</label>
                    </td>
                      </tr>
                        @endforeach
                        @endif
                       
                      </tbody>
                    </table>
                  </div>
                  <button type="submit">Save</button>
</form>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<!-- <script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script> -->
@endsection
