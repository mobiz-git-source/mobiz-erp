@extends('layouts.layout')

@section('content')

<style>
/* Tree view styling */
.tree-view {
    list-style-type: none;
    padding-left: 20px;
}

.tree-item {
    margin: 5px 0;
    padding: 5px;
    border-left: 2px solid #e0e0e0;
}

.tree-item.group {
    background-color: #f8f9fa;
    border-left: 2px solid #007bff;
    font-weight: bold;
}

.tree-item.normal {
    margin-left: 20px;
    background-color: #ffffff;
}

.arrow-toggle {
    cursor: pointer;
    margin-right: 5px;
    font-size: 12px;
}

.toggle-head {
    cursor: pointer;
    color: #007bff;
}

.action-buttons {
    display: inline-block;
    margin-left: 15px;
}

.action-buttons .btn {
    padding: 2px 8px;
    font-size: 12px;
    margin-right: 5px;
}

.child-heads {
    margin-left: 25px;
}

.code-badge {
    background-color: #6c757d;
    color: white;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 11px;
    margin-right: 8px;
}

.type-badge {
    background-color: #17a2b8;
    color: white;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 11px;
    margin-left: 8px;
}
</style>

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-6">
                            <h4 class="card-title">Account Heads</h4>
                        </div>
                        <div class="col-6 text-end">
                            <a href="{{ url('account-heads/create') }}" class="btn btn-primary">
                                <i class="mdi mdi-plus"></i> New Account Head
                            </a>
                        </div>
                    </div>

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="table-responsive">
<table class="table table-bordered" id="value-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Account Type</th>
                                    <th>Classification</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Display groups with their children -->
                                @foreach($accountHeads as $head)
                                    <tr class="table-primary">
                                        <td>
                                            <strong>{{ $head->Code }}</strong>
                                        </td>
                                        <td>
                                            <strong>{{ $head->name }}</strong>
                                            <span class="badge badge-info ml-2">Group</span>
                                        </td>
                                        <td>{{ $head->account_type }}</td>
                                        <td>{{ $head->classification }}</td>
                                        <td>
                                            <button onclick="handleNew({{ $head->id }})" class="btn btn-sm btn-primary">
                                                <i class="mdi mdi-plus"></i> Add Account
                                            </button>
                                            <a href="{{ url('account-heads/edit', $head->id) }}" class="btn btn-sm btn-warning">
                                                <i class="mdi mdi-pencil"></i> Edit
                                            </a>
                                            <button onclick="handleDelete({{ $head->id }})" class="btn btn-sm btn-danger">
                                                <i class="mdi mdi-delete"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Display child accounts under this group -->
                                    @foreach($head->children as $child)
                                        <tr style="background-color: #f8f9fa;">
                                            <td style="padding-left: 40px;">{{ $child->Code }}</td>
                                            <td>
                                                <i class="mdi mdi-subdirectory-arrow-right"></i> {{ $child->name }}
                                            </td>
                                            <td>{{ $child->account_type }}</td>
                                            <td>{{ $child->classification }}</td>
                                            <td>
                                                <a href="{{ url('account-heads/edit', $child->id) }}" class="btn btn-sm btn-warning">
                                                    <i class="mdi mdi-pencil"></i> Edit
                                                </a>
                                                <button onclick="handleDelete({{ $child->id }})" class="btn btn-sm btn-danger">
                                                    <i class="mdi mdi-delete"></i> Delete
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    
                                    <!-- Add empty row for spacing between groups -->
                                    <tr style="height: 10px; background-color: transparent;">
                                        <td colspan="5"></td>
                                    </tr>
                                @endforeach
                                
                                <!-- Display ungrouped accounts (if any) -->
                                @if($ungroupedAccounts && $ungroupedAccounts->count() > 0)
                                    <tr class="table-warning">
                                        <td colspan="5">
                                            <strong>Ungrouped Accounts</strong>
                                        </td>
                                    </tr>
                                    @foreach($ungroupedAccounts as $account)
                                        <tr>
                                            <td>{{ $account->Code }}</td>
                                            <td>{{ $account->name }}</td>
                                            <td>{{ $account->account_type }}</td>
                                            <td>{{ $account->classification }}</td>
                                            <td>
                                                <a href="{{ url('account-heads/edit', $account->id) }}" class="btn btn-sm btn-warning">
                                                    <i class="mdi mdi-pencil"></i> Edit
                                                </a>
                                                <button onclick="handleDelete({{ $account->id }})" class="btn btn-sm btn-danger">
                                                    <i class="mdi mdi-delete"></i> Delete
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function handleNew(parentId) {
    const baseUrl = '{{ url("account-heads/create") }}';
    const newUrl = `${baseUrl}?parent_id=${parentId}`;
    window.location.href = newUrl;
}

function handleDelete(id) {
    if (confirm('Are you sure you want to delete this account head?')) {
        const baseUrl = '{{ url("account-heads/delete") }}';
        const newUrl = `${baseUrl}/${id}`;
        window.location.href = newUrl;
    }
}
</script>
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
</script>

@endsection