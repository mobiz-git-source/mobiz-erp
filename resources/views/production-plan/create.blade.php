<!-- resources/views/production-plan/create.blade.php -->
@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Production Order</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
        <div class="card-header">
            <h3>Create Production Order</h3>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif
           
           @if ($errors->any())
            <div class="alert alert-danger">
              <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif
            <form id="productionOrderForm" action="{{ route('production-plan.generate') }}" method="POST">
                @csrf
                
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Unit</th>
                                <th>Invoiced Qty</th>
                                <th>Planned Qty</th>
                                <th>Required Qty</th>
                                <th>Location</th>
                                <th>Plan Qty (User Entry)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                            <tr>
                                <td>{{ $item->productt->name ?? 'N/A' }}</td>
                                <td>{{ $item->unitData->name ?? 'N/A' }}</td>
                                <td>{{ $item->invoiced_quantity }}</td>
                                <td>{{ $item->planned_qty }}</td>
                                <td>{{ $item->required_qty }}</td>
                                <td>
                                    <select name="items[{{ $item->id }}][location]" class="form-control" >
                                        <option value="">Select Location</option>
                                        @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                                    <input type="number" 
                                           name="items[{{ $item->id }}][planned_qty]" 
                                           class="form-control planned-qty-input" 
                                           data-required="{{ $item->required_qty }}"
                                           min="0" 
                                           max="{{ $item->required_qty }}"
                                           step="0.001"
                                           required
                                           value="0.00">
                                    <small class="text-muted">Max: {{ $item->required_qty }}</small>
                                </td>
                                <td>
                                    <button type="button" 
                                            class="btn btn-info btn-sm view-details" 
                                            data-id="{{ $item->id }}">
                                        <i class="fas fa-info-circle"></i> Details
                                    </button>
                                </td>
                            </tr>
                            @empty
                           
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($items->count() > 0)
                <div class="text-center mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-cogs"></i> Generate Production Order
                    </button>
                </div>
                @endif
            </form>
        </div>
    </div>
</div>
      </div>
    </div>


<!-- Enhanced Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Sales Order Details & History</h5>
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
                                <th>SO Number</th>
                                <td id="so-number"></td>
                            </tr>
                            <tr>
                                <th>Customer</th>
                                <td id="customer-name"></td>
                            </tr>
                            <tr>
                                <th>Product</th>
                                <td id="product-name"></td>
                            </tr>
                            <tr>
                                <th>Invoiced Qty</th>
                                <td id="invoiced-quantity"></td>
                            </tr>
                            <tr>
                                <th>Current Planned Qty</th>
                                <td id="planned-quantity"></td>
                            </tr>
                            <tr>
                                <th>Required Qty</th>
                                <td id="required-quantity"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Planned Quantity History</h6>
                        <div class="table-responsive">
                            <table class="table table-sm" id="history-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Qty Added</th>
                                        <th>Location</th>
                                        <th>Added By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- History will be populated here -->
                                </tbody>
                            </table>
                            <div id="no-history" class="text-center text-muted">
                                No planning history available.
                            </div>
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
    // View details button click
    $('.view-details').click(function() {
        var itemId = $(this).data('id');
        
        // Show loading
        $('#detailsModal').modal('show');
        $('#history-table tbody').empty();
        $('#no-history').show();
        
        $.ajax({
            url: "{{ str_replace('/__ID__', '', route('production-plan.details', '__ID__')) }}/" + itemId,
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    // Update basic information
                    $('#so-number').text(response.data.sales_order);
                    $('#customer-name').text(response.data.customer);
                    $('#product-name').text(response.data.product);
                    $('#invoiced-quantity').text(response.data.invoiced_quantity);
                    $('#planned-quantity').text(response.data.planned_qty);
                    $('#required-quantity').text(response.data.required_qty);
                    
                    // Update history
                    if (response.data.history && response.data.history.length > 0) {
                        $('#no-history').hide();
                        response.data.history.forEach(function(record) {
                            $('#history-table tbody').append(
                                '<tr>' +
                                '<td>' + record.date + '</td>' +
                                '<td>' + record.planned_qty + '</td>' +
                                '<td>' + record.location + '</td>' +
                                '<td>' + record.added_by + '</td>' +
                                '</tr>'
                            );
                        });
                    }
                }
            },
            error: function() {
                alert('Error loading details. Please try again.');
            }
        });
    });
    
    // Validate planned quantity doesn't exceed required quantity
    $('.planned-qty-input').on('change', function() {
        var maxVal = $(this).attr('max');
        var currentVal = $(this).val();
        var requiredQty = $(this).data('required');
        
        if (parseFloat(currentVal) > parseFloat(maxVal)) {
            alert('Planned quantity cannot exceed required quantity: ' + requiredQty);
            $(this).val('');
            $(this).focus();
        }
    });
    
    // Form submission validation
    $('#productionOrderForm').submit(function(e) {
        var hasErrors = false;
        var errorMessage = '';
        
        $('.planned-qty-input').each(function() {
            var maxVal = parseFloat($(this).attr('max'));
            var currentVal = parseFloat($(this).val()) || 0;
            
            if (currentVal > maxVal) {
                hasErrors = true;
                errorMessage = 'Planned quantity cannot exceed required quantity';
                return false;
            }
            
            // if ($(this).closest('tr').find('select').val() === '') {
            //     hasErrors = true;
            //     errorMessage = 'Please select location for all items';
            //     return false;
            // }
        });
        
        if (hasErrors) {
            e.preventDefault();
            alert(errorMessage);
        }
    });
});
</script>
@endsection