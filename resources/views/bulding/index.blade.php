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
      <div class="mz-hero"><div><h1>Buildings</h1><p>Properties and their units</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('bulding.create') }}"><i class="mdi mdi-plus"></i> New building</a></div></div>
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
                    <table class="table align-middle" id="value-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Building ID</th>
                                <th>Building No</th>
                                <th>Name</th>
                                <th>Plot No</th>
                                <th>Status</th>
                                <th width="180">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($buildings as $key => $building)
                                <tr>
                                    <td>{{ $key + 1 }}</td>
                                    <td>{{ $building->bulding_id ?? '-' }}</td>
                                    <td>{{ $building->bulding_no ?? '-' }}</td>
                                    <td>{{ $building->name ?? '-' }}</td>
                                    <td>{{ $building->ploat_no ?? '-' }}</td>
                                    <td>
                                        @if($building->status == 1)
                                            <span class="badge bg-success badge-status">Active</span>
                                        @else
                                            <span class="badge bg-danger badge-status">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('bulding.edit', $building->id) }}" class="btn btn-sm btn-info text-white">
                                            Edit
                                        </a>

                                        <form action="{{ route('bulding.destroy', $building->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Are you sure you want to delete this building?');">
                                            @csrf
                             @method('DELETE')
              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                            <button type="submit" class="btn btn-sm btn-danger">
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
@section('script')
<script>
$(document).ready( function () {
    $('#value-table').DataTable();
});
</script>
@endsection