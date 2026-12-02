 @extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>DMS Types</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('type.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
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
                        <th>Type</th>
                        <th>Actions</th>
                          
                        </tr>
                      </thead>
                      <tbody>
                     
            @foreach($types as $type)
                <tr>
                    <td>{{ $loop->iteration }}</td> 
                    <td>{{ $type->name }}</td>
                    <td>{{ $type->type }}</td>
                    <td>  <a href="{{ route('type.edit', $type->id) }}" class="btn btn-primary btn-sm">Edit</a>
                    <form action="{{ route('type.destroy', $type->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this entry?');">
                      @csrf
                      @method('DELETE')
                      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                     <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                     </form>
                    </td>
             @endforeach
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

