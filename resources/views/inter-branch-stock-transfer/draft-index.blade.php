@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Inter-branch stock transfers - drafts</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('inter-branch-stock-transfer.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif
                    
                    @if($message = Session::get('error'))
                    <div class="alert alert-danger">
                        <p>{{$message}}</p>
                    </div>
                    @endif
                    
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('inter-branch-stock-transfer.draft-index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="from_date">From Date</label>
                                    <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="to_date">To Date</label>
                                    <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="from_branch">From Branch</label>
                                    <select name="from_branch" id="from_branch" class="form-control">
                                        <option value="">All From Branches</option>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}" {{ request('from_branch') == $branch->id ? 'selected' : '' }}>
                                                {{ $branch->branch_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="to_branch">To Branch</label>
                                    <select name="to_branch" id="to_branch" class="form-control">
                                        <option value="">All To Branches</option>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}" {{ request('to_branch') == $branch->id ? 'selected' : '' }}>
                                                {{ $branch->branch_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mz-filters">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="from_location">From Location</label>
                                    <select name="from_location" id="from_location" class="form-control">
                                        <option value="">All From Locations</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ request('from_location') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="to_location">To Location</label>
                                    <select name="to_location" id="to_location" class="form-control">
                                        <option value="">All To Locations</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" {{ request('to_location') == $location->id ? 'selected' : '' }}>
                                                {{ $location->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4" style="display: flex; align-items: flex-end;">
                                <div class="form-group" style="width: 100%;">
                                    <button type="submit" class="btn btn-primary" style="margin-right: 10px;">
                                        <i class="mdi mdi-filter"></i> Filter
                                    </button>
                                    <a href="{{ route('inter-branch-stock-transfer.draft-index') }}" class="btn btn-secondary">
                                        <i class="mdi mdi-refresh"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <p class="card-description"></p>
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Transfer No</th>
                                    <th>From Branch</th>
                                    <th>To Branch</th>
                                    <th>From Location</th>
                                    <th>To Location</th>
                                    <th>Total Items</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($transfers))
                                    @foreach($transfers as $key => $transfer)
                                    <tr>
                                        <td class="name">{{ date('d-m-Y', strtotime($transfer->transfer_date)) }}</td>
                                        <td class="name">{{ $transfer->invoice_no }}</td>
                                        <td>{{ $transfer->fromBranch ? $transfer->fromBranch->branch_name : 'N/A' }}</td>
                                        <td>{{ $transfer->toBranch ? $transfer->toBranch->branch_name : 'N/A' }}</td>
                                        <td>{{ $transfer->fromLocation ? $transfer->fromLocation->name : 'N/A' }}</td>
                                        <td>{{ $transfer->toLocation ? $transfer->toLocation->name : 'N/A' }}</td>
                                        <td class="text-center">{{ count($transfer->detail) }}</td>
                                        <td>
                                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('inter-branch-stock-transfer.confirm-page', $transfer->id) }}">
                                                Confirm
                                            </a>
                                            <!-- @if($transfer->status == 'Draft')
                                                <a class="btn btn-minier btn-danger btn-delete" href="javascript:void(0)" onclick="confirmDelete({{ $transfer->id }})">
                                                    Delete
                                                </a>
                                                <form id="delete-form-{{ $transfer->id }}" action="{{ route('inter-branch-stock-transfer.destroy', $transfer->id) }}" method="POST" style="display: none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            @endif -->
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                <tr>
                                    <td colspan="8" class="text-center">
                                        @if(request('from_date') || request('to_date') || request('from_branch') || request('to_branch') || request('from_location') || request('to_location'))
                                            No draft transfers found for the selected filters!
                                        @else
                                            No draft transfers found!
                                        @endif
                                    </td>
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

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdown UX
        $('#from_branch, #to_branch, #from_location, #to_location').select2({
            placeholder: "Select option",
            allowClear: true
        });
        
        // Auto-submit form on filter change (optional)
        $('#from_branch, #to_branch, #from_location, #to_location, #from_date, #to_date').on('change', function() {
            // Uncomment below to auto-submit on change
            // $(this).closest('form').submit();
        });
    });
    
    function confirmDelete(id) {
        if (confirm('Are you sure you want to delete this draft transfer?')) {
            document.getElementById('delete-form-' + id).submit();
        }
    }
</script>
@endsection