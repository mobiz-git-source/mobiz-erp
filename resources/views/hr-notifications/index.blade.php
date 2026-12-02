@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>HR Notifications</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('hr-notifications.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    
                <div class="table-responsive">
                    <table class="table" id="value-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Priority</th>
                                <th>Target</th>
                                <th>Recipients</th>
                                <th>Read Rate</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <!-- <th>Actions</th> -->
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($notifications as $key=> $notification)
                            <tr>
                                <td>{{ $key +1 }}</td>
                                <td>{{ $notification->title }}</td>
                                <td>{{ $notification->type }}</td>
                                <td>
                                    <span class="badge badge-{{ $notification->priority_badge }}">
                                        {{ $notification->priority }}
                                    </span>
                                </td>
                                <td>{{ $notification->target_type }}</td>
                                <td>{{ $notification->recipients->count() }}</td>
                                <td>
                                    @php
                                        $total = $notification->recipients->count();
                                        $read = $notification->recipients->where('is_read', true)->count();
                                        $rate = $total > 0 ? round(($read/$total)*100) : 0;
                                    @endphp
                                    <div class="progress">
                                        <div class="progress-bar bg-success" style="width: {{ $rate }}%">
                                            {{ $rate }}%
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $notification->creator->name ?? 'N/A' }}</td>
                                <td>{{ $notification->created_at->format('Y-m-d H:i') }}</td>
                                <!-- <td>
                                    <a href="{{ route('hr-notifications.show', $notification) }}" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form action="{{ route('hr-notifications.destroy', $notification) }}" 
                                          method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                                        <button type="submit" class="btn btn-sm btn-danger" 
                                                onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td> -->
                            </tr>
                            @endforeach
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
    $(document).ready(function () {
        $('#value-table').DataTable();
    });
</script>
@endsection