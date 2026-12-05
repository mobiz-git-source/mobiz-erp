@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Users</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('user.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                  {{$user_count}} out of {{$store->no_of_users}} Users
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Name</th>
                          <th>User Type</th>
                           <th>Role</th>
                         
                          <th>User Name</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($user))
                        @foreach($user as $key=>$user)
                        <tr id="{{$user->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$user->name}}</td>
                            <td>
    @if($user->user_type == 'web')
        Web User
    @elseif($user->user_type == 'app')
        App User
    @elseif($user->user_type == 'both')
        Both
    @else
        -
    @endif
</td>
<td>
    @if($user->user_type == 'web')
        @foreach($user->rol as $rol)
            {{ $rol->name }}
        @endforeach

    @elseif($user->user_type == 'app')
        {{ $user->app_role_name }}

    @elseif($user->user_type == 'both')
        Web:
        @foreach($user->rol as $rol)
            {{ $rol->name }}
        @endforeach
        <br>
        App: {{ $user->app_role_name }}

    @endif
</td>                            <td class="name">{{$user->email}}</td>
                          
                          
                            <td><form action="{{ route('user.destroy',$user->id) }}" method="post">
                            <a class="btn btn-minier btn-warning btn-info btn-sm" href="{{ route('user.password',$user->id) }}">Password Update </a>
                            <a class="btn btn-minier btn-warning btn-edit btn-sm" href="{{ route('user.edit',$user->id) }}"><i class="fa fa-edit"></i> </a>
                            @if(in_array($user->user_type, ['app', 'both'], true))<a class="btn btn-minier btn-info btn-sm" href="{{ route('app-access', ['user' => $user->id]) }}" title="Which icons this user sees in the app">App access</a>@endif
                           @if($user->user_type != 'app')

    <a class="btn btn-minier btn-info btn-edit btn-sm"
       href="{{ route('store.menu', $user->id) }}">
        Menu
    </a>

    <a class="btn btn-success btn-sm"
       href="{{ route('user.dashboard.settings', ['id' => $user->id]) }}"
       title="Dashboard Settings">
        Dashboard Settings
    </a>

@endif
 @if($storeSettings && $storeSettings->multibranch == 'Yes')
<a class="btn btn-primary btn-sm"
   href="{{ route('user.branch',$user->id) }}">
    Branch
</a>
@endif
                            @csrf
                            @method('DELETE')
                              <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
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
