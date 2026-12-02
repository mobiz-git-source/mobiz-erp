@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Customer Signup Requests</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success">
                            {{ $message }}
                        </div>
                    @endif

                    @if ($message = Session::get('error'))
                        <div class="alert alert-danger">
                            {{ $message }}
                        </div>
                    @endif

                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-hover" id="signup-requests-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Full Name</th>
                                    <th>Company</th>
                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th>ERP Customer ID</th>
                                    <th>Status</th>

                                    <th>Request Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($signupRequests as $key => $request)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $request->full_name }}</td>
                                        <td>{{ $request->company_name }}</td>
                                        <td>{{ $request->email }}</td>
                                        <td>{{ $request->mobile }}</td>
                                      
                                        <td>
                                            @if($request->erp_customer_id)
                                                <span class="">{{ $request->customer->name }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                          <td>
                                            @if($request->status == 'pending')
                                                <span class="badge badge-warning">Pending</span>
                                            @elseif($request->status == 'approved')
                                                <span class="badge badge-success">Approved</span>
                                            @else
                                                <span class="badge badge-danger">Rejected</span>
                                            @endif
                                        </td>
                                        <td>{{ $request->created_at->format('d-m-Y ') }}</td>
                                        <td>
                                            @if($request->status == 'pending')
                                                <a href="{{ route('signup-requests.show', $request->id) }}" 
                                                   class="btn btn-primary btn-sm">
                                                   Manage
                                                </a>
                                            @else
                                                <span class="text-muted">Completed</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center">
                                            No signup requests found.
                                        </td>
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

@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('#signup-requests-table').DataTable({
            "order": [[8, "desc"]], // Sort by Request Date descending
          
            "language": {
                "emptyTable": "No signup requests available",
                "search": "Search requests:"
            }
        });
    });
</script>
@endsection