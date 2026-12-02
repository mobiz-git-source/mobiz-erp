{{-- resources/views/inter-branch-stock-transfer/index.blade.php --}}
@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Inter-branch stock transfers</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('inter-branch-stock-transfer.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ $message }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    @if($message = Session::get('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ $message }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('inter-branch-stock-transfer.index') }}" class="mb-3">
                        <div class="row">
                            <div class="col-md-2">
                                <input type="text" name="from_branch" class="form-control" placeholder="From Branch"
                                    value="{{ request('from_branch') }}">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="to_branch" class="form-control" placeholder="To Branch"
                                    value="{{ request('to_branch') }}">
                            </div>
                             <div class="col-md-2">
        <input type="text" name="from_location" class="form-control"
            placeholder="From Location"
            value="{{ request('from_location') }}">
    </div>

    <div class="col-md-2">
        <input type="text" name="to_location" class="form-control"
            placeholder="To Location"
            value="{{ request('to_location') }}">
    </div>

                            <!-- <div class="col-md-2">
                                <select name="status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="Draft" {{ request('status') == 'Draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="Approved" {{ request('status') == 'Approved' ? 'selected' : '' }}>Approved</option>
                                    <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                                </select>
                            </div> -->
                            <div class="col-md-2">
                                <input type="date" name="from_date" class="form-control"
                                    value="{{ request('from_date', date('Y-m-d')) }}">
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="to_date" class="form-control"
                                    value="{{ request('to_date', date('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <a href="{{ route('inter-branch-stock-transfer.index') }}" class="btn btn-secondary">Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Transfer Date</th>
                                    <th>Transfer No</th>
                                    <th>From Branch</th>
                                    <th>To Branch</th>
                                    <th>From Location</th>
                                    <th>To Location</th>
                                    <th>Status</th>
                                    <th>Narration</th>
                                    <th>Created By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($transfers))
                                    @foreach($transfers as $key => $transfer)
                                    <tr>
                                        <td>{{ $transfers->firstItem() + $key }}</td>
                                        <td>{{ \Carbon\Carbon::parse($transfer->transfer_date)->format('Y-m-d') }}</td>
                                        <td class="name">{{ $transfer->invoice_no }}</td>
                                        <td>{{ $transfer->fromBranch ? $transfer->fromBranch->branch_name : 'N/A' }}</td>
                                        <td>{{ $transfer->toBranch ? $transfer->toBranch->branch_name : 'N/A' }}</td>
                                        <td>{{ $transfer->fromLocation ? $transfer->fromLocation->name : 'N/A' }}</td>
                                        <td>{{ $transfer->toLocation ? $transfer->toLocation->name : 'N/A' }}</td>
                                        <td>
                                            @php
                                                $statusClass = '';
                                                if($transfer->status == 'Draft') $statusClass = 'badge badge-warning';
                                                elseif($transfer->status == 'Approved') $statusClass = 'badge badge-success';
                                                elseif($transfer->status == 'Rejected') $statusClass = 'badge badge-danger';
                                                else $statusClass = 'badge badge-info';
                                            @endphp
                                            <span class="{{ $statusClass }}">{{ $transfer->status }}</span>
                                        </td>
                                        <td class="name">{{ Str::limit($transfer->narration, 30) ?? 'N/A' }}</td>
                                        <td>{{ $transfer->user ? $transfer->user->name : 'N/A' }}</td>
                                        <td>
                                            <a class="btn btn-minier btn-info" href="{{ route('inter-branch-stock-transfer.show', $transfer->id) }}">
                                                <i class="mdi mdi-eye"></i> View
                                            </a>
                                            
                                            @if($transfer->status === 'Draft')
                                                <a class="btn btn-minier btn-warning" href="{{ route('inter-branch-stock-transfer.edit', $transfer->id) }}">
                                                    <i class="mdi mdi-pencil"></i> Edit
                                                </a>
                                                <button type="button" class="btn btn-minier btn-danger" onclick="confirmDelete({{ $transfer->id }})">
                                                    <i class="mdi mdi-delete"></i> Delete
                                                </button>
                                            @endif
                                            
                                            @if($transfer->status === 'Draft' && $transfer->to_branch_id == auth()->user()->branch_id)
                                                <a class="btn btn-minier btn-success" href="{{ route('inter-branch-stock-transfer.show', $transfer->id) }}">
                                                    <i class="mdi mdi-check-circle"></i> Confirm Transfer
                                                </a>
                                            @endif
                                            
                                            
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="11" class="text-center">No Records Found!</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    @if(isset($transfers) && method_exists($transfers, 'links'))
                        <div class="row mt-4">
                            <div class="col-md-12">
                                {{ $transfers->appends(request()->query())->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this transfer?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form id="deleteForm" method="POST">
                    @csrf
                    @method('DELETE')
                        <input type="hidden" name="idempotency_token" id="delete_idempotency_token" value="">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Initialize DataTable if needed (optional)
        // Uncomment if you want to use DataTable features
        /*
        $('#value-table').DataTable({
            "order": [[1, 'desc']],
          
            "language": {
                "emptyTable": "No records found"
            }
        });
        */
    });
    
   function confirmDelete(id) {
    // ✅ Generate fresh UUID for idempotency
    const uuid = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });

    $('#delete_idempotency_token').val(uuid);

    var form = $('#deleteForm');
    form.attr('action', '{{ route("inter-branch-stock-transfer.index") }}/' + id);
    $('#deleteModal').modal('show');
}
</script>
@endsection