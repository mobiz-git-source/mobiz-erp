@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

@php
    $today = \Carbon\Carbon::today()->toDateString();
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Production Plan</h1></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('production-plan.create') }}"><i class="mdi mdi-plus"></i> New</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
              
                 
                    
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif
                        
                        @if(session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif
                        
                        <!-- Status Filter -->
                        <div class="row">
                          <!-- Filters -->
                        <form method="GET" action="{{ route('production-plan.index') }}">
                            <div class="row mb-3 mz-filters">
                               

                                <div class="col-md-4">
                                   <label>From Date</label>
<input type="date" name="from_date" class="form-control"
                               value="{{ request('from_date', $today) }}">
                                </div>

                                <div class="col-md-4">
                                   <label>To Date</label>
<input type="date" name="to_date" class="form-control"
                               value="{{ request('to_date', $today) }}">
                                </div>

                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filter
                                    </button>
                                    <a href="{{ route('production-plan.index') }}" class="btn btn-secondary">
                                        Reset
                                    </a>
                                </div>
                            </div>
                        </form>

                        </div>
                        
                        <!-- Production Orders Table -->
                        <div class="table-responsive">
                            <table class="table " id="productionOrdersTable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Invoice No</th>
                                        <th>SO Number</th>
                                        <th>Product</th>
                                        <th>Customer</th>
                                        <th>Planned Qty</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Added By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($productionOrders as $order)
                                    <tr data-status="{{ $order->status }}" data-date="{{ $order->created_at->format('Y-m-d') }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $order->created_at->format('Y-m-d') }}</td>
                                         <td>{{ $order->invoice_no }}</td>
                                        <td>
                                            @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->goodsOutOrderr)
                                                {{ $order->goodsOutOrderDetail->goodsOutOrderr->invoice_no ?? 'N/A' }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->productt)
                                                {{ $order->goodsOutOrderDetail->productt->name ?? 'N/A' }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->goodsOutOrderr && $order->goodsOutOrderDetail->goodsOutOrderr->customerr)
                                                {{ $order->goodsOutOrderDetail->goodsOutOrderr->customerr->name ?? 'N/A' }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>{{ $order->planned_qty }}</td>
                                        <td>{{ $order->warehouse->name ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge 
                                                @if($order->status == 'pending') badge-warning
                                                @elseif($order->status == 'in_progress') badge-info
                                                @elseif($order->status == 'completed') badge-success
                                                @else badge-danger @endif">
                                                {{ ucfirst($order->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $order->user->name ?? 'N/A' }}</td>
                                        <td>
                                            <div class="btn" role="">
                                                <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#orderModal{{ $order->id }}">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            
                                            <!-- View Modal -->
                                            <div class="modal fade" id="orderModal{{ $order->id }}" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Production Order Details</h5>
                                                            <button type="button" class="close" data-dismiss="modal">
                                                                <span>&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <h6>Order Information</h6>
                                                                    <table class="table table-sm">
                                                                        <tr>
                                                                            <th>Production Order ID:</th>
                                                                            <td>{{ $order->id }}</td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>SO Number:</th>
                                                                            <td>
                                                                                @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->goodsOutOrderr)
                                                                                    {{ $order->goodsOutOrderDetail->goodsOutOrderr->invoice_no }}
                                                                                @else
                                                                                    N/A
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Customer:</th>
                                                                            <td>
                                                                                @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->goodsOutOrderr && $order->goodsOutOrderDetail->goodsOutOrderr->customerr)
                                                                                    {{ $order->goodsOutOrderDetail->goodsOutOrderr->customerr->name }}
                                                                                @else
                                                                                    N/A
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Product:</th>
                                                                            <td>
                                                                                @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->productt)
                                                                                    {{ $order->goodsOutOrderDetail->productt->name }}
                                                                                @else
                                                                                    N/A
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Unit:</th>
                                                                            <td>
                                                                                @if($order->goodsOutOrderDetail && $order->goodsOutOrderDetail->unitData)
                                                                                    {{ $order->goodsOutOrderDetail->unitData->name }}
                                                                                @else
                                                                                    N/A
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <h6>Production Details</h6>
                                                                    <table class="table table-sm">
                                                                        <tr>
                                                                            <th>Planned Quantity:</th>
                                                                            <td>{{ $order->planned_qty }}</td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Location:</th>
                                                                            <td>{{ $order->warehouse->name ?? 'N/A' }}</td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Status:</th>
                                                                            <td>
                                                                                <span class="badge 
                                                                                    @if($order->status == 'pending') badge-warning
                                                                                    @elseif($order->status == 'in_progress') badge-info
                                                                                    @elseif($order->status == 'completed') badge-success
                                                                                    @else badge-danger @endif">
                                                                                    {{ ucfirst($order->status) }}
                                                                                </span>
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Created At:</th>
                                                                            <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                                                                        </tr>
                                                                        <tr>
                                                                            <th>Created By:</th>
                                                                            <td>{{ $order->user->name ?? 'N/A' }}</td>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="10" class="text-center">
                                            <div class="alert alert-info">
                                                No production orders found.
                                            </div>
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
</div>

<!-- Status Update Form (Hidden) -->
<form id="statusUpdateForm" method="POST" style="display: none;">
    @csrf
    @method('PUT')
    <input type="hidden" name="status" id="statusInput">
</form>
@endsection

@section('script')
<script>
$(document).ready(function() {
    // Status filter
    $('#statusFilter').change(function() {
        var status = $(this).val();
        if (status) {
            $('#productionOrdersTable tbody tr').hide();
            $('#productionOrdersTable tbody tr[data-status="' + status + '"]').show();
        } else {
            $('#productionOrdersTable tbody tr').show();
        }
    });
    
    // Date filter
    $('#dateFilter').change(function() {
        var date = $(this).val();
        if (date) {
            $('#productionOrdersTable tbody tr').hide();
            $('#productionOrdersTable tbody tr[data-date="' + date + '"]').show();
        } else {
            $('#productionOrdersTable tbody tr').show();
        }
    });
});

function updateStatus(orderId, status) {
    if (confirm('Are you sure you want to update the status?')) {
        // Create form dynamically
        var form = document.getElementById('statusUpdateForm');
        form.action = '/production-plan/' + orderId + '/status';
        document.getElementById('statusInput').value = status;
        form.submit();
    }
}
</script>
@endsection