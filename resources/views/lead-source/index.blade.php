@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Lead Source</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('lead-sources.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          @if ($message = Session::get('success'))
            <div class="alert alert-success">
              <p>{{ $message }}</p>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Source Name</th>
                  <th>Description</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @if(count($leadSources))
                  @foreach($leadSources as $key => $leadSource)
                    <tr id="{{ $leadSource->id }}">
                      <td>{{ $key + 1 }}</td>
                      <td>{{ $leadSource->source_name }}</td>
                      <td>{{ $leadSource->description }}</td>
                      <td>
                          <a class="btn btn-warning btn-sm" href="{{ route('lead-sources.edit', $leadSource->id) }}">
                            <i class="fa fa-edit"></i>
                          </a>
                          <!-- <form action="{{ route('lead-sources.destroy', $leadSource->id) }}" method="POST" style="display:inline-block;"
                        onsubmit="return confirm('Are you sure you want to delete this Lead Source?');">
                    @csrf
                    @method('DELETE')
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                  </form> -->
                     
                      </td>
                    </tr>
                  @endforeach
                @else
                  <tr><td colspan="4" class="text-center">Sorry, no records found!</td></tr>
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
