@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Warehouse stock transactions</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    <!-- Product Selection Form -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <form action="{{ route('warehouse-stock-transactions.index') }}" method="GET" id="productFilterForm">
                                <div class="form-group">
                                    <label for="product_id">Select Product</label>
                                    <select name="product_id" id="product_id" class="form-control select2">
                                        <option value="">-- Select Product --</option>
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}" 
                                                {{ $selectedProductId == $product->id ? 'selected' : '' }}>
                                                {{ $product->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Delete All Button -->
                        @if($selectedProductId && $transactions->count() > 0)
                        <div class="col-md-6 text-right" style="padding-top: 30px;">
                            <button type="button" class="btn btn-danger" id="deleteAllBtn">
                                <i class="fas fa-trash"></i> Delete All Transactions
                            </button>
                        </div>
                        @endif
                    </div>

                    <!-- Product Information -->
                    @if($selectedProductId && $productInfo)
                    <div class="alert alert-info">
                        <strong>Product:</strong> {{ $productInfo->name }}
                        <span class="badge badge-primary ml-2">
                            Total Transactions: {{ $transactions->count() }}
                        </span>
                    </div>
                    @endif

                    <!-- Transactions Table -->
                    @include('warehouse-stock-transactions.partials.transactions-table')
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete All</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete all transactions for this product?</p>
                <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                <p>Total transactions to be deleted: <strong id="deleteCount">{{ $transactions->count() }}</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteAllForm" action="{{ route('warehouse-stock-transactions.delete-all') }}" method="POST">
                    @csrf
                    @method('DELETE')
                                          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                    <input type="hidden" name="product_id" value="{{ $selectedProductId }}">
                    <button type="submit" class="btn btn-danger">Yes, Delete All</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .select2-container {
        width: 100% !important;
    }
    .badge {
        font-size: 14px;
        padding: 8px 12px;
    }
    .table th {
        background-color: #f8f9fa;
    }
    .table tr.deleted {
        background-color: #f8d7da !important;
        opacity: 0.7;
    }
</style>
@endpush

@section('script')
<script>
    $(document).ready(function() {
        // Initialize Select2 for better UX
        $('#product_id').select2({
            placeholder: 'Search and select a product',
            allowClear: true
        });

        // Auto-submit form on product selection
        $('#product_id').on('change', function() {
            if ($(this).val()) {
                $('#productFilterForm').submit();
            } else {
                window.location.href = '{{ route("warehouse-stock-transactions.index") }}';
            }
        });

        // Delete All functionality
        $('#deleteAllBtn').on('click', function() {
            $('#deleteConfirmModal').modal('show');
        });

        // Handle delete form submission via AJAX
        $('#deleteAllForm').on('submit', function(e) {
            e.preventDefault();
            
            let form = $(this);
            let url = form.attr('action');
            let data = form.serialize();
            
            $.ajax({
                url: url,
                type: 'DELETE',
                data: data,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        alert(response.message);
                        
                        // Reload page to show updated data
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr) {
                    alert('Error deleting transactions. Please try again.');
                    console.log(xhr.responseText);
                }
            });
        });
    });
</script>
@endsection