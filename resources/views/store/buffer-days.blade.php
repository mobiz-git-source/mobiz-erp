@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Store buffer days</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('store.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                          <th>Name</th>
                          <th>Pending Days</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($result))
                        @foreach($result as $key=>$res)
                        <tr id="{{$res[0]}}">
                            <td>{{1+$key}}  <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ route('store.view',$res[0]) }}"> View</a></td>
                            <td class="name">{{$res[1]}}</td>
                            <td>
                            <label class="btn btn-danger">{{$res[2]}}</label></td>
                            <td><form action="{{ route('store.destroy',$res[0]) }}" method="post">
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('store.edit',$res[0]) }}"><i class="fa fa-edit"></i> Edit</a>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">delete</button>
                              </form>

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
