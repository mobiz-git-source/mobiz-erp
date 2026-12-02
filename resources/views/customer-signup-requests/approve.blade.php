@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Signup request</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row mb-4">
                        <div class="col-6">
                            
                        </div>
                        <div class="col-6" style="text-align:end;">
                            <a href="{{ route('signup-requests.index') }}" 
                               class="btn btn-secondary btn-sm">
                               <i class="mdi mdi-arrow-left"></i> Back to List
                            </a>
                        </div>
                    </div>

                    @if (session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Request Details -->
                   <div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Request Details</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-12">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Full Name:</strong> {{ $signupRequest->full_name }}</td>
                        <td><strong>Company Name:</strong> {{ $signupRequest->company_name }}</td>
                        <td><strong>Email:</strong> {{ $signupRequest->email }}</td>
                      
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
                           

                    <!-- Action Section -->
                    @if($signupRequest->status == 'pending')
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Take Action</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="form-label">Select Customer *</label>
                                        <select class="form-control select2" id="customerSelect" style="width: 100%;">
                                            <option value="">-- Select a Customer --</option>
                                            @foreach($customers as $customer)
                                                <option value="{{ $customer->id }}" 
                                                        data-erp-id="{{ $customer->erp_customer_id ?? $customer->id }}">
                                                    {{ $customer->name }} 
                                                   
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Select the existing customer to link this request</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <input type="hidden" class="form-control" id="erpIdDisplay" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-12 text-end">
                                    <!-- Reject Button Form -->
                                    <form action="{{ route('signup-requests.reject', $signupRequest->id) }}" 
                                          method="POST" 
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to reject this request?')">
                                        @csrf
                                        <button type="submit" class="btn btn-danger">
                                            <i class="mdi mdi-close-circle"></i> Reject Request
                                        </button>
                                    </form>

                                    <!-- Approve Button Form -->
                                    <form action="{{ route('signup-requests.approve', $signupRequest->id) }}" 
                                          method="POST" 
                                          class="d-inline"
                                          id="approveForm">
                                        @csrf
                                        <input type="hidden" name="customer_id" id="selectedCustomerId">
                                        <button type="submit" class="btn btn-success" id="approveBtn" disabled>
                                            <i class="mdi mdi-check-circle"></i> Approve Request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="alert alert-info">
                        <h5><i class="mdi mdi-information"></i> Request Already Processed</h5>
                        <p>This request has already been {{ $signupRequest->status }} on 
                           {{ $signupRequest->updated_at->format('d-m-Y H:i:s') }}</p>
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
        // Initialize Select2
        $('.select2').select2({
            placeholder: "-- Select a Customer --",
            allowClear: true
        });

        // Update ERP ID display and enable/disable approve button
        $('#customerSelect').change(function() {
            var selectedOption = $(this).find('option:selected');
            var customerId = selectedOption.val();
            var erpId = selectedOption.data('erp-id');
            
            // Update hidden input for form submission
            $('#selectedCustomerId').val(customerId);
            
            // Update ERP ID display
            if (erpId) {
                $('#erpIdDisplay').val(erpId);
            } else {
                $('#erpIdDisplay').val('Not available');
            }
            
            // Enable/disable approve button
            if (customerId) {
                $('#approveBtn').prop('disabled', false);
            } else {
                $('#approveBtn').prop('disabled', true);
            }
        });

        // Approve form validation
        $('#approveForm').submit(function(e) {
            var customerId = $('#selectedCustomerId').val();
            
            if (!customerId) {
                e.preventDefault();
                alert('Please select a customer before approving.');
                return false;
            }
            
            if (!confirm('Are you sure you want to approve this request?')) {
                return false;
            }
        });
    });
</script>

<style>
    .select2-container--default .select2-selection--single {
        height: 40px;
        border: 1px solid #ced4da;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px;
    }
    .btn {
        min-width: 150px;
    }
</style>
@endsection