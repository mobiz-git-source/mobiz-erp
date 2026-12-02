@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>WPS Entities</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('wps-entities.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          @if ($message = Session::get('success'))
          <div class="alert alert-success mt-3">
            <p>{{ $message }}</p>
          </div>
          @endif

          <div class="table-responsive mt-4">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Description</th>
                  
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @if(count($entities))
                  @foreach($entities as $entity)
                  <tr>
                    <td>{{ $entity->id }}</td>
                    <td>{{ $entity->name }}</td>
                    <td>{{ $entity->description }}</td>
                   
                    <td>
                      <a href="{{ route('wps-entities.edit', $entity->id) }}" class="btn btn-sm btn-outline-secondary btn-icon-text">Edit</a>
                      <!-- <form action="{{ route('wps-entities.destroy', $entity->id) }}" method="POST" style="display:inline-block;">
                        @csrf
                        @method('DELETE')
                         <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <button class="btn btn-sm btn-outline-danger btn-icon-text" onclick="return confirm('Are you sure?')">Delete</button>
                      </form> -->
                    </td>
                  </tr>
                  @endforeach
                @else
                  <tr><td colspan="6" class="text-center">No records found!</td></tr>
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
  $(document).ready(function () {
      $('#value-table').DataTable();
  });
</script>
@endsection
