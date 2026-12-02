@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Stock takes</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif
                    
                    @if($message = Session::get('error'))
                    <div class="alert alert-danger">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    <p class="card-description"></p>
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Date</th>
                                    <th>Van</th>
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
                                    <td class="name"> 
                                        @foreach($data->van as $van) 
                                            {{$van->name}}
                                        @endforeach
                                    </td>
                                    <td class="name">{{$data->invoice_no}}</td> 
                                    <td class="name"> 
                                        @foreach($data->user as $user) 
                                            {{$user->name}}
                                        @endforeach
                                    </td>
                                    <td class="name">
                                        @if($data->status == 'Pending')
                                            <span class="badge badge-warning">Pending</span>
                                        @elseif($data->status == 'Complete')
                                            <span class="badge badge-success">Complete</span>
                                        @elseif($data->status == 'Cancelled')
                                            <span class="badge badge-danger">Cancelled</span>
                                        @endif
                                    </td> 
                                    <td> 
                                        @if($data->adjusted_status==0) 
                                            <label class="badge badge-danger">Pending</label>
                                        @else
                                            <label class="badge badge-success">Adjusted</label> 
                                        @endif
                                    </td>
                                    <td>
                                        <a class="btn btn-minier btn-info btn-view btn-sm" href="{{ url('stock-tacke-view',$data->id) }}">
                                            View
                                        </a>
                                       @if($data->adjusted_status==0) 
                                            <form action="{{ route('stock-tacke.destroy', $data->id) }}" method="POST" style="display:inline-block;">
    @csrf
    @method('DELETE')
     <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <button type="submit" class="btn btn-minier btn-danger btn-sm" onclick="return confirm('Are you sure you want to cancel this stock take?')">
        Cancel
    </button>
</form>

                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                                @else
                                <tr><td colspan="8">Sorry, No Records found!</td></tr>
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

