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
      <div class="mz-hero"><div><h1>Tenants</h1><p>Tenants, their IDs and documents</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('tenant.create') }}"><i class="mdi mdi-plus"></i> New tenant</a></div></div>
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
                          <th>Tenant ID</th>
<th>Name</th>
<th>Mobile Number</th>
<th>Status</th>
                                <th width="180">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                          @forelse($tenants as $key=>$tenant)
                                <tr>
                                    <td>{{$tenants->firstItem()+$key}}</td>
                                    <td>{{$tenant->tenant_id}}</td>
                                    <td>{{$tenant->name ?? ''}}</td>
                                    <td>{{$tenant->mobile_number}}</td>
                                    <td>{{$tenant->status}}</td>
                                    <td>
                                       <a href="{{route('tenant.edit',$tenant->id)}}"
class="btn btn-sm btn-info text-white">
Edit
</a>

<form action="{{route('tenant.destroy',$tenant->id)}}"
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