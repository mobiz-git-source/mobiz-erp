@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Tax</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('tax.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                          <th>Percentage</th>
                          <th>Is Default </th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($tax))
                        @foreach($tax as $key=>$tax)
                        <tr id="{{$tax->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$tax->name}}</td>
                            <td class="name">{{$tax->percentage}}</td>
                              <td class="name">{{$tax->is_default}}</td>
                            <td><form action="{{ route('tax.destroy',$tax->id) }}" method="post">
                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('tax.edit',$tax->id) }}"><i class="fa fa-edit"></i> </a>
                            @csrf
                            @method('DELETE')
                             <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i></button>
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
