@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .building-list-page .page-card {
        border: 0;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,.07);
    }

    .building-list-page .table thead th {
        background: #f8faff;
        color: #374151;
        font-weight: 700;
        border-bottom: 1px solid #e8edf5;
    }

    .building-list-page .badge-status {
        padding: 8px 12px;
        border-radius: 20px;
        font-size: 12px;
    }
</style>

<div class="main-panel mz-panel building-list-page">
  <div class="content-wrapper">
    <div class="mz mz-skin page-card">
      <div class="mz-hero"><div><h1>Property units</h1><p>Units in each building</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('units.create') }}"><i class="mdi mdi-plus"></i> New unit</a></div></div>
      <div class="mz-card skin-body">
                                @if(session('success'))
                    <div class="alert alert-success">
                        <i class="mdi mdi-check-circle-outline"></i> {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger">
                        <i class="mdi mdi-alert-circle-outline"></i> {{ session('error') }}
                    </div>
                @endif

                @if(session('warning'))
                    <div class="alert alert-warning">
                        <i class="mdi mdi-alert-outline"></i> {{ session('warning') }}
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                          <th>Unit ID</th>
<th>Building</th>
<th>Name</th>
<th>Status</th>
                                <th width="180">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                          @forelse($units as $key=>$unit)
                                <tr>
                                    <td>{{$units->firstItem()+$key}}</td>
                                    <td>{{$unit->units_id}}</td>
                                    <td>{{$unit->bulding->name ?? ''}}</td>
                                    <td>{{$unit->name}}</td>
                                    <td>@if($unit->unit_status=='Occupied')

<span class="badge bg-primary badge-status">
Occupied
</span>

@elseif($unit->unit_status=='Vacant')

<span class="badge bg-success badge-status">
Vacant
</span>

@else

<span class="badge bg-warning badge-status">
{{$unit->unit_status}}
</span>

@endif</td>
                                    <td>
                                       <a href="{{route('units.edit',$unit->id)}}"
class="btn btn-sm btn-info text-white">
Edit
</a>

<form action="{{route('units.destroy',$unit->id)}}"
method="POST"
class="d-inline"
onsubmit="return confirm('Delete this unit?')">

@csrf
@method('DELETE')
                   <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

<button class="btn btn-sm btn-danger">
Delete
</button>

</form>
                                    </td>
                                   
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No building records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection