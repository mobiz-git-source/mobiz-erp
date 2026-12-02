    @extends('layouts.layout')
    @section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
    <style>
    .required:after {
        content:" *";
        color: red;
    }
    .status-active {
        color: #28a745;
        font-weight: 600;
    }
    .status-inactive {
        color: #6c757d;
        font-weight: 600;
    }
    .status-deleted {
        color: #dc3545;
        font-weight: 600;
    }
    .action-buttons .btn {
        padding: 5px 10px;
        margin: 0 3px;
    }
    </style>
    <div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Factory Overheads</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('factory.overheads.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
      <div>
        <div class="skin-body">
                

                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                @endif

                @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    {{ session('warning') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                @endif

                <div class="table-responsive">
                <table class="table " id="value-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Overhead Name</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($overheads as $index => $overhead)
                        <tr class="@if($overhead->trashed()) table-danger @elseif(!$overhead->is_active) table-warning @endif">
                        <td>{{ $index + 1 }}</td>
                        <td>
                            {{ $overhead->overhead_name }}
                            @if($overhead->trashed())
                            <span class="badge badge-danger ml-2">Deleted</span>
                            @endif
                        </td>
                        <td>
                            @if($overhead->trashed())
                            <span class="status-deleted">Deleted</span>
                            @elseif($overhead->is_active)
                            <span class="status-active">Active</span>
                            @else
                            <span class="status-inactive">Inactive</span>
                            @endif
                        </td>
                        <td class="action-buttons">
                            @if($overhead->trashed())
                            <form action="{{ route('factory.overheads.restore', $overhead->id) }}" method="POST" class="d-inline">
                                @csrf
                                 <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                                <button type="submit" class="btn btn-success btn-sm" title="Restore" onclick="return confirm('Are you sure you want to restore this overhead?')">
                                <i class="mdi mdi-restore"></i>
                                </button>
                            </form>
                            @else
                            <a href="{{ route('factory.overheads.edit', $overhead->id) }}" class="btn btn-primary btn-sm" title="Edit">
                                <i class="mdi mdi-pencil"></i>
                            </a>
                            
                            <form action="{{ route('factory.overheads.toggle.status', $overhead->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-sm" title="{{ $overhead->is_active ? 'Deactivate' : 'Activate' }}" onclick="return confirm('Are you sure you want to change the status?')">
                                <i class="mdi mdi-power"></i>
                                </button>
                            </form>
                            
                            <form action="{{ route('factory.overheads.destroy', $overhead->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                                <button type="submit" class="btn btn-danger btn-sm" title="Delete" onclick="return confirm('Are you sure you want to delete this overhead?')">
                                <i class="mdi mdi-delete"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                        </tr>
                    @empty
                        <tr>
                        <td colspan="5" class="text-center">No factory overheads found.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            </div>
            </div>
        </div>
        </div>
    </div>
    </div>
    @endsection

    @section('script')
    <script>
    $(document).ready(function() {
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
        $('.alert').alert('close');
        }, 5000);
    });
    </script>

  
<script>
$(document).ready( function () {
    $('#value-table').DataTable();
});
</script>

    @endsection