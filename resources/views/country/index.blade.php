@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .action-icons .btn-icon {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            width: 34px;
                            height: 34px;
                            padding: 0;
                            border: none;
                            border-radius: 10px;
                            margin-right: 6px;
                            font-size: 14px;
                            line-height: 1;
                            transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
                        }
                        .action-icons .btn-icon:last-child { margin-right: 0; }
                        .action-icons .btn-icon:hover:not(:disabled) {
                            transform: translateY(-2px);
                            box-shadow: 0 6px 14px rgba(20, 20, 43, 0.12);
                        }
                        .action-icons .btn-icon:focus {
                            box-shadow: 0 0 0 3px rgba(111, 66, 193, 0.15);
                        }
                        .action-icon-view {
                            background: #eef2ff;
                            color: #4f5bd5;
                        }
                        .action-icon-view:hover {
                            background: #e1e7ff;
                            color: #4f5bd5;
                        }
                        .action-icon-edit {
                            background: #eaf6f0;
                            color: #1a9d63;
                        }
                        .action-icon-edit:hover {
                            background: #dcf1e6;
                            color: #1a9d63;
                        }
                        .action-icon-delete {
                            background: #fdecea;
                            color: #e5484d;
                        }
                        .action-icon-delete:hover:not(:disabled) {
                            background: #fbdcd9;
                            color: #e5484d;
                        }
                        .action-icon-delete:disabled {
                            background: #f3f3f5;
                            color: #b8bcc4;
                            cursor: not-allowed;
                        }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Countries</h1><p>Countries, ISO codes, phone digits and document requirements</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('country.create') }}"><i class="mdi mdi-plus"></i> New country</a></div></div>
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
                          <th>ISO Code</th>
                           <th>Default</th>
                          <th>Status</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($country))
                        @foreach($country as $key=>$country)
                        <tr id="{{$country->id}}">
                            <td>{{1+$key}}</td>
                            <td class="name">{{$country->name}}</td>
                              <td class="name">{{$country->iso_code}}</td>
                             <td>
                        @if($country->is_default == 1)
                            <label class="btn btn-primary btn-sm">
                                Yes
                            </label>
                        @else
                            <label class="btn btn-secondary btn-sm">
                                No
                            </label>
                        @endif
                    </td>
                            <td>
                            @if($country->status==0) <label class="btn btn-danger">Deative</label>@else<lable class="btn btn-success">Active</label> @endif</td>
                             <td>
                                            {{-- Edit icon --}}
                                            <a class="btn btn-sm btn-icon action-icon-edit"
                                               href="{{ route('country.edit', $country->id) }}"
                                               title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </a>

                                            {{-- Delete icon (only if country is not used) --}}
                                            @if(!$country->is_used)
                                                <form action="{{ route('country.destroy', $country->id) }}"
                                                      method="post"
                                                      style="display:inline-block;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="idempotency_token"
                                                           value="{{ \Illuminate\Support\Str::uuid() }}">
                                                    <button type="submit"
                                                           class="btn btn-sm btn-icon action-icon-delete"
                                                            title="Delete"
                                                            onclick="return confirm('Are you sure you want to delete this country?');">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            @else
                                                {{-- Disabled delete icon with tooltip --}}
                                                <button type="button" class="btn btn-sm btn-icon action-icon-delete" 
                                                        title="Cannot delete: Country is used in other records"
                                                        disabled>
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            @endif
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
