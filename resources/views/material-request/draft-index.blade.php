@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Material Requests to Confirm</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('material-request/create') }}"><i class="mdi mdi-plus"></i> New</a>@include('partials.back-link', ['url' => url('material-request/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    
                     @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
<br>
                    <form method="GET" action="{{ url('material-request/draft-list') }}" class="mb-3">
                        <div class="row">
                            <div class="col-md-3">
                                <select name="from_warehouse" class="form-control">
                                    <option value="">Select From Warehouse</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" {{ request('from_warehouse') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="to_warehouse" class="form-control">
                                    <option value="">Select To Warehouse</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" {{ request('to_warehouse') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="workcenter_id" class="form-control">
                                    <option value="">Select Workcenter</option>
                                    @foreach($workcenters as $workcenter)
                                        <option value="{{ $workcenter->id }}" {{ request('workcenter_id') == $workcenter->id ? 'selected' : '' }}>
                                            {{ $workcenter->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="shift_id" class="form-control">
                                    <option value="">Select Shift</option>
                                    @foreach($shifts as $shift)
                                        <option value="{{ $shift->id }}" {{ request('shift_id') == $shift->id ? 'selected' : '' }}>
                                            {{ $shift->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">Filter</button>
                                <a href="{{ url('material-request/draft-list') }}" class="btn btn-secondary">Reset</a>
                           
                        </div>
                    </form>
                 
                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Request No</th>
                                    <th>Production Order</th>
                                    <th>From Location</th>
                                    <th>To Location</th>
                                    <th>Workcenter</th>
                                    <th>Shift</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($requests))
                                    @foreach($requests as $req)
                                    <tr>
                                        <td class="name">{{ sys_date($req->request_date) }}</td>
                                        <td class="name">{{ $req->request_no }}</td>
                                        <td>{{ optional($req->productionOrder)->invoice_no ?? '—' }}</td>
                                        <td>{{ $req->fromWarehouse ? $req->fromWarehouse->name : 'At transfer' }}</td>
                                        <td>{{ $req->toWarehouse ? $req->toWarehouse->name : 'N/A' }}</td>
                                        <td>{{ $req->workcenter ? $req->workcenter->name : 'N/A' }}</td>
                                        <td>{{ $req->shift ? $req->shift->name : 'N/A' }}</td>
                                        <td>
                                            <a class="btn btn-minier btn-warning btn-edit" href="{{ route('material-request.confirm-page', $req->id) }}">View & Confirm</a>
                                            <!-- <a class="btn btn-minier btn-info" href="{{ route('material-request.view', $req->id) }}">View</a> -->
                                        </td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="8" class="text-center">Sorry, No Records found!</td></tr>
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
    $(document).ready(function() {
        // Initialize DataTable if needed
        $('#value-table').DataTable({
            "order": [[0, 'desc']],
            "language": {
                "emptyTable": "No draft requests found"
            }
        });
    });
</script>
@endsection