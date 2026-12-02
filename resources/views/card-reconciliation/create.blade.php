@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* Remove spinner arrows from all amount/number inputs on this page */
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
    }

    /* Compact, modern styling for the receipts table */
    .receipts-table {
        font-size: 0.875rem;
        border-collapse: separate;
        border-spacing: 0;
    }
    .receipts-table thead th {
        padding: 0.5rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        white-space: nowrap;
        vertical-align: middle;
        border-bottom-width: 1px;
    }
    .receipts-table tbody td {
        padding: 0.4rem 0.75rem;
        vertical-align: middle;
        line-height: 1.3;
    }
    .receipts-table tbody tr:hover {
        background-color: rgba(0, 0, 0, 0.02);
    }
    .receipts-table .paid-input {
        height: 30px;
        padding: 2px 8px;
        font-size: 0.8125rem;
        border-radius: 4px;
    }
    .receipts-table .commission-display {
        font-size: 0.8125rem;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Card Reconciliation Settlement</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row mb-4">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                            <a href="{{ url('card-reconciliation') }}" class="btn btn-secondary btn-sm">
                                <i class="mdi mdi-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>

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

                    <form action="{{ route('card-reconciliation.store') }}" method="POST" id="cardReconciliationForm">
                        @csrf
            <input type="hidden" name="idempotency_token" id="idempotency_token" value="{{ Str::uuid() }}">

                        <!-- Header Information -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label for="payment_date" class="form-label"> Date*</label>
                                <input type="date" class="form-control" name="payment_date" id="payment_date"
                                       value="{{ date('Y-m-d') }}"
                                       min="{{ $erpStartDate ?? '' }}"
                                       required onchange="validatePaymentDate(this)">
                                <div id="date_error" class="text-danger small" style="display:none;">
                                    Date cannot be before ERP start date.
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label for="payment_channel_id" class="form-label">Payment Channel*</label>
                                <select class="form-control" name="payment_channel_id" id="payment_channel_id" required>
                                    <option value="">Select Payment Channel</option>
                                    @foreach ($paymentChannels as $channel)
                                        <option value="{{ $channel->id }}" 
                                                data-bank-id="{{ $channel->bank_id }}"
                                                data-bank-name="{{ $channel->bank->bank_name ?? 'N/A' }}"
                                                data-supplier-id="{{ $channel->supplier_id }}"
                                                data-supplier-name="{{ $channel->supplier->customer_name ?? $channel->supplier->name ?? 'N/A' }}"
                                                data-supplier-gl="{{ $channel->supplier->payable_gl_id ?? '' }}">
                                            {{ $channel->channel_name }}
                                            <!-- @if($channel->supplier)
                                                - {{ $channel->supplier->customer_name ?? $channel->supplier->name }}
                                            @endif -->
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="currency_id" class="form-label">Currency*</label>
                                <select class="form-control" name="currency_id" id="currency_id" required>
                                    @foreach ($currency as $cur)
                                        <option value="{{ $cur->id }}" 
                                            {{ $cur->is_default == 'Yes' ? 'selected' : '' }}>
                                            {{ $cur->currency }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label for="main_exchange_rate" class="form-label">Exchange Rate</label>
                                <input type="number" class="form-control" name="main_exchange_rate" 
                                       id="main_exchange_rate" step="0.0001" value="1" readonly>
                            </div>
                        </div>

                        <!-- Amount Summary -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label for="main_doc_amount" class="form-label">Doc Amount*</label>
                                <input type="number" class="form-control" name="main_doc_amount" 
                                       id="main_doc_amount" step="0.01" required>
                            </div>

                            <div class="col-md-3">
                                <label for="main_local_amount" class="form-label">Local Amount</label>
                                <input type="number" class="form-control" name="main_local_amount" 
                                       id="main_local_amount" step="0.01" readonly>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="allocated_amount" class="form-label">Allocated Amount</label>
                                <input type="number" class="form-control" 
                                       name="allocated_amount" 
                                       id="allocated_amount" 
                                       step="0.01" 
                                       readonly>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="commission_amount" class="form-label">Commission Amount</label>
                                <input type="number" class="form-control" name="commission_amount" 
                                       id="commission_amount" step="0.01" readonly value="0">
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label for="fee_allocation" class="form-label">Fee Allocation</label>
                                <input type="number" class="form-control" name="fee_allocation"
                                       id="fee_allocation" step="0.01" min="0" value="0">
                                <small class="text-muted">Deducted from Commission Amount before posting.</small>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="narration" class="form-label">Narration</label>
                                <input type="text" class="form-control" name="narration" 
                                       placeholder="Enter settlement description">
                            </div>

                            <!-- Supplier and Bank Information (Read-only) -->
                            <div class="col-md-3">
                                <label class="form-label">Supplier</label>
                                <div id="selected_supplier_display" class="form-control bg-light" 
                                     style="cursor: not-allowed; height: 38px; line-height: 38px; padding: 0 12px;">
                                    Select a payment channel
                                </div>
                                <input type="hidden" name="supplier_id" id="selected_supplier_id">
                                <input type="hidden" name="supplier_gl_id" id="selected_supplier_gl">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Bank Account</label>
                                <div id="selected_bank_display" class="form-control bg-light" 
                                     style="cursor: not-allowed; height: 38px; line-height: 38px; padding: 0 12px;">
                                    Select a payment channel
                                </div>
                                <input type="hidden" name="bank_id" id="selected_bank_id">
                            </div>
                        </div>

                        <!-- Card Reconciliation Table Container (Initially Hidden) -->
                        <div id="reconciliations-container" style="display: none;">
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <span id="selected-channel-name">Selected Channel</span>
                                        <span id="total-amount-badge" class="badge bg-info float-end">Total: 0.00</span>
                                    </h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover receipts-table mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="text-center">#</th>
                                                    <th class="text-center">Receipt Date</th>
                                                    <th class="text-center">Receipt No</th>
                                                    <th class="text-right">Doc Amount</th>
                                                    <th class="text-right">Local Amount</th>
                                                    <th class="text-right">Paid Amount</th>
                                                    <th class="text-right">Commission Amt</th>
                                                </tr>
                                            </thead>
                                            <tbody id="reconciliations-table-body">
                                                <!-- Dynamic content will be loaded here -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="row mt-4">
                            <div class="col-md-12 text-end">
                                <button type="submit" class="btn btn-success" id="submit_button">
                                    <i class="mdi mdi-content-save"></i> Submit Settlement
                                </button>
                            </div>
                        </div>
                        
                        <input type="hidden" name="allocated_amount" id="allocated_amount_hidden" value="0">
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// Store reconciliations data globally
let allReconciliations = @json($groupedReconciliations);

$(document).ready(function() {
    // Payment Channel Change Handler
    $('#payment_channel_id').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const channelId = $(this).val();
        const container = $('#reconciliations-container');
        const tableBody = $('#reconciliations-table-body');
        
        if (channelId) {
            // Update hidden inputs
            $('#selected_supplier_id').val(selectedOption.data('supplier-id'));
            $('#selected_supplier_gl').val(selectedOption.data('supplier-gl'));
            $('#selected_bank_id').val(selectedOption.data('bank-id'));
            
            // Update display fields
            $('#selected_supplier_display').text(
                selectedOption.data('supplier-name') || 'N/A'
            );
            $('#selected_bank_display').text(
                selectedOption.data('bank-name') || 'N/A'
            );
            
            // Update selected channel name
            $('#selected-channel-name').text(selectedOption.text());
            
            // Load reconciliations for selected channel
            if (allReconciliations[channelId]) {
                const channelData = allReconciliations[channelId];
                const reconciliations = channelData.reconciliations;
                
                // Clear table
                tableBody.empty();
                
                // Add rows to table
                reconciliations.forEach(function(reconciliation, index) {
                    const receiptDate = reconciliation.display_date || 'N/A';
                    
                    let receiptNo = 'N/A';
                    if (reconciliation.receipt1) {
                        receiptNo = reconciliation.receipt1.invoice_no || 'N/A';
                    } else if (reconciliation.receipt2) {
                        receiptNo = reconciliation.receipt2.voucher_no || 'N/A';
                    }
                    
                    const row = `
                        <tr data-reconciliation-id="${reconciliation.id}">
                            <td class="text-center">${index + 1}</td>
                            <td class="text-center">${receiptDate}</td>
                            <td class="text-center">${receiptNo}</td>
                            <td class="text-right">${parseFloat(reconciliation.total_amount).toFixed(2)}</td>
                            <td class="text-right">${parseFloat(reconciliation.total_amount).toFixed(2)}</td>
                            <td class="text-right">
                                <input type="number" 
                                       class="form-control paid-input"
                                       data-reconciliation-id="${reconciliation.id}"
                                       data-total-amount="${reconciliation.total_amount}"
                                       name="paid_amounts[${reconciliation.id}]"
                                       value=""
                                       step="0.01"
                                       min="0"
                                       max="${reconciliation.total_amount}"
                                       placeholder="Click to enter amount"
                                       readonly
                                       style="background-color: #f8f9fa; cursor: pointer; text-align: right;">
                            </td>
                            <td class="text-right">
                                <span class="commission-display" 
                                      data-reconciliation-id="${reconciliation.id}">
                                    0.00
                                </span>
                            </td>
                        </tr>
                    `;
                    tableBody.append(row);
                });
                
                // Update total amount badge
                $('#total-amount-badge').text(`Total: ${parseFloat(channelData.total_amount).toFixed(2)}`);
                
                // Show container
                container.show();
            } else {
                // No reconciliations for this channel
                tableBody.html(`
                    <tr>
                        <td colspan="7" class="text-center">
                            <div class="alert alert-info m-0">
                                No pending card reconciliations found for this payment channel.
                            </div>
                        </td>
                    </tr>
                `);
                container.show();
            }
            
        } else {
            // Reset if no channel selected
            $('#selected_supplier_display').text('Select a payment channel');
            $('#selected_bank_display').text('Select a payment channel');
            $('#selected_supplier_id').val('');
            $('#selected_supplier_gl').val('');
            $('#selected_bank_id').val('');
            
            // Hide container
            container.hide();
        }
        
        calculateBalance();
    });
    
    // Click on paid amount field - Make editable and auto-fill with total amount
    $(document).on('click', '.paid-input', function() {
         const docAmountRaw = $('#main_doc_amount').val();
         const docAmount = parseFloat(docAmountRaw);

    if (docAmountRaw === '' || isNaN(docAmount)) {
        alert('Please enter Document Amount first.');
        $('#main_doc_amount').focus();
        return;
    }
        // If already in edit mode, do nothing
        if ($(this).hasClass('editing')) {
            return;
        }
        
        const totalAmount = parseFloat($(this).data('total-amount')) || 0;
        const currentValue = $(this).val() || '';
        
        // Set to edit mode
        // $(this).addClass('editing')
        //        .prop('readonly', false)
        //        .css('background-color', 'white')
        //        .css('cursor', 'text')
        //        .css('color', '#333')
        //        .focus();
        
        // AUTO-FILL WITH TOTAL AMOUNT if field is empty
        if (!currentValue) {
            $(this).val(totalAmount.toFixed(2));
        }
        
        // Select all text for easy editing
        $(this).select();
        
        // Add blur handler for this specific instance
        $(this).one('blur', function() {
            const finalValue = parseFloat($(this).val()) || 0;
            
            // Validate - ensure value doesn't exceed total amount
            if (finalValue > totalAmount) {
                alert('Paid amount cannot exceed total amount: ' + totalAmount.toFixed(2));
                $(this).val(totalAmount.toFixed(2));
            }
            
            // Style based on whether there's a value
            if (finalValue === 0) {
                // No value - back to placeholder state
                $(this).val('')
                       .prop('readonly', true)
                       .css('background-color', '#f8f9fa')
                       .css('cursor', 'pointer')
                       .css('color', '#6c757d');
            } else {
                // Has value - show as filled
                $(this).prop('readonly', true)
                       .css('background-color', '#e8f5e8')
                       .css('cursor', 'default')
                       .css('color', '#333');
            }
            
            $(this).removeClass('editing');
            calculateBalance();
        });
        
        // Add Enter key support
        $(this).one('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).blur();
            }
            
            // Esc key to cancel and clear
            if (e.key === 'Escape') {
                e.preventDefault();
                $(this).val('')
                       .blur();
            }
        });
    });
    
    // When user types in paid input while it's editable
    $(document).on('input', '.paid-input.editing', function() {
        const totalAmount = parseFloat($(this).data('total-amount')) || 0;
        const currentValue = parseFloat($(this).val()) || 0;
        
        // Live validation - if user exceeds total, cap it
        if (currentValue > totalAmount) {
            $(this).val(totalAmount.toFixed(2));
        }
    });
    
    // Double-click to clear and edit
    $(document).on('dblclick', '.paid-input', function(e) {
         const docAmountRaw = $('#main_doc_amount').val();
         const docAmount = parseFloat(docAmountRaw);

    if (docAmountRaw === '' || isNaN(docAmount)) {
        alert('Please enter Document Amount first.');
        $('#main_doc_amount').focus();
        return;
    }
        e.preventDefault();
        
        if ($(this).hasClass('editing')) {
            return;
        }
        
        const totalAmount = parseFloat($(this).data('total-amount')) || 0;
        
        // // Set to edit mode with empty value
        // $(this).addClass('editing')
        //        .prop('readonly', false)
        //        .css('background-color', 'white')
        //        .css('cursor', 'text')
        //        .css('color', '#333')
        //        .val('')
        //        .focus();
        
        // Add blur handler for this specific instance
        $(this).one('blur', function() {
            const finalValue = parseFloat($(this).val()) || 0;
            
            // Validate
            if (finalValue > totalAmount) {
                alert('Paid amount cannot exceed total amount: ' + totalAmount.toFixed(2));
                $(this).val(totalAmount.toFixed(2));
            }
            
            // Style based on value
            if (finalValue === 0) {
                $(this).val('')
                       .prop('readonly', true)
                       .css('background-color', '#f8f9fa')
                       .css('cursor', 'pointer')
                       .css('color', '#6c757d');
            } else {
                $(this).prop('readonly', true)
                       .css('background-color', '#e8f5e8')
                       .css('cursor', 'default')
                       .css('color', '#333');
            }
            
            $(this).removeClass('editing');
            calculateBalance();
        });
        
        // Add Enter key support
        $(this).one('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $(this).blur();
            }
        });
    });
    
    // Add a helper tooltip
    $(document).on('mouseenter', '.paid-input:not(.editing)', function() {
        const currentValue = $(this).val();
        const totalAmount = parseFloat($(this).data('total-amount')) || 0;
        
        if (!currentValue) {
            $(this).attr('title', 'Click to enter amount (auto-fills with ' + totalAmount.toFixed(2) + ')');
        } else {
            $(this).attr('title', 'Click to edit amount (double-click to clear)');
        }
    });
    
    // Calculate local amount based on doc amount and exchange rate
    function calculateLocalAmount() {
        const rate = parseFloat($('#main_exchange_rate').val()) || 1;
        const docAmount = parseFloat($('#main_doc_amount').val()) || 0;
        const localAmount = (rate * docAmount).toFixed(2);
        
        $('#main_local_amount').val(localAmount);
        calculateBalance();
    }
    
    // Calculate balance amount
    function calculateBalance() {
        const docAmount = parseFloat($('#main_doc_amount').val()) || 0;
        let totalPaidAmount = 0;
        let selectedReconciliationIds = [];
        
        // Calculate total paid amount and collect selected IDs
        $('.paid-input').each(function() {
            const paidAmount = parseFloat($(this).val()) || 0;
            if (paidAmount > 0) {
                totalPaidAmount += paidAmount;
                selectedReconciliationIds.push($(this).data('reconciliation-id'));
            }
        });
        
        // Allocated amount = total paid amount
        const allocatedAmount = totalPaidAmount;
        
        // Update allocated amount fields
        $('#allocated_amount').val(allocatedAmount.toFixed(2));
        $('#allocated_amount_hidden').val(allocatedAmount.toFixed(2));
        
        // Commission amount = (allocated amount - doc amount) - fee allocation.
        // Fee Allocation corrects the raw commission figure — without it, commission_amount
        // would show/post higher than it actually should. This IS the value submitted to
        // the server; there's no separate "net" field, this already is net.
        const feeAllocation = parseFloat($('#fee_allocation').val()) || 0;
        const commissionAmount = (allocatedAmount - docAmount - feeAllocation).toFixed(2);
        $('#commission_amount').val(commissionAmount);
        
        // Update commission display per row
        updateCommissionDisplay(totalPaidAmount, commissionAmount);
        
        // Store selected IDs in hidden field for form submission
        updateSelectedReconciliations(selectedReconciliationIds);
    }
    
    // Recalculate whenever the fee allocation itself changes.
    $(document).on('input', '#fee_allocation', function() {
        calculateBalance();
    });
    
    function updateCommissionDisplay(totalPaidAmount, totalCommission) {
        let remainingCommission = parseFloat(totalCommission) || 0;
        let processedRows = 0;
        
        // Count rows with paid amount
        const paidRows = $('.paid-input').filter(function() {
            return parseFloat($(this).val()) > 0;
        });
        const totalRows = paidRows.length;
        
        if (totalPaidAmount <= 0) {
            $('.commission-display').text('0.00');
            return;
        }
        
        paidRows.each(function(index) {
            const paidAmount = parseFloat($(this).val()) || 0;
            const commissionSpan = $(this).closest('tr').find('.commission-display');
            
            let rowCommission = 0;
            
            if (processedRows === totalRows - 1) {
                // Last row gets the remaining commission
                rowCommission = remainingCommission;
            } else {
                // Calculate proportionally
                rowCommission = (parseFloat(totalCommission) * paidAmount) / totalPaidAmount;
                rowCommission = Math.round(rowCommission * 100) / 100;
                remainingCommission -= rowCommission;
            }
            
            commissionSpan.text(rowCommission.toFixed(2));
            processedRows++;
        });
    }
    
    function updateSelectedReconciliations(ids) {
        // Remove any existing hidden inputs
        $('input[name="reconciliation_ids[]"]').remove();
        
        // Add new hidden inputs for each selected reconciliation
        ids.forEach(function(id) {
            $('#cardReconciliationForm').append(
                `<input type="hidden" name="reconciliation_ids[]" value="${id}">`
            );
        });
    }
    
    // When user enters doc amount
    $('#main_doc_amount').on('input', function() {
        calculateLocalAmount();
    });
    
    // Auto-calculate when page loads if there's already a doc amount
    if ($('#main_doc_amount').val()) {
        calculateLocalAmount();
    }
    
    // Form submission
    $('#cardReconciliationForm').on('submit', function(e) {
        e.preventDefault();
        
        const paymentChannelId = $('#payment_channel_id').val();
        if (!paymentChannelId) {
            alert('Please select a payment channel.');
            return false;
        }
        
        const docAmountRaw = $('#main_doc_amount').val();
        const docAmount = parseFloat(docAmountRaw);
        if (docAmountRaw === '' || isNaN(docAmount)) {
            alert('Please enter a valid Doc Amount.');
            return false;
        }

        const commissionAmount = parseFloat($('#commission_amount').val()) || 0;
        const feeAllocation = parseFloat($('#fee_allocation').val()) || 0;
        if (feeAllocation < 0) {
            alert('Fee allocation cannot be negative.');
            return false;
        }
        if (commissionAmount < 0) {
            alert('Fee allocation is larger than the commission amount — this would make Commission Amount negative. Please reduce the fee allocation.');
            return false;
        }
        
        // Check if at least one reconciliation has a paid amount
        const paidCount = $('.paid-input').filter(function() {
            return parseFloat($(this).val()) > 0;
        }).length;
        
        if (paidCount === 0) {
            alert('Please enter paid amounts for at least one reconciliation.');
            return false;
        }
        
        // Validate that total paid amount matches allocations
        const allocatedAmount = parseFloat($('#allocated_amount').val()) || 0;
        if (allocatedAmount <= 0) {
            alert('Please ensure allocated amount is greater than zero.');
            return false;
        }
        
        // Optional: Warn if allocated amount doesn't match doc amount
        // const difference = Math.abs(allocatedAmount - docAmount);
        // if (difference > 0.01) { // Allow small rounding differences
        //     if (!confirm('Allocated amount (' + allocatedAmount.toFixed(2) + ') differs from Doc Amount (' + docAmount.toFixed(2) + '). This will create a commission entry. Continue?')) {
        //         return false;
        //     }
        // }
        
        // Show loading
        $('#submit_button').prop('disabled', true)
            .html('<i class="mdi mdi-loading mdi-spin"></i> Processing...');
        
        // Submit the form
        this.submit();
    });
    
    // Initialize - hide container on page load
    $('#reconciliations-container').hide();
});

    function validatePaymentDate(input) {
        const erpStart = input.min;
        const selected = input.value;
        const errDiv = document.getElementById('date_error');
        if (selected && erpStart && selected < erpStart) {
            errDiv.style.display = 'block';
            errDiv.textContent = 'Date cannot be before ERP start date (' + erpStart + ').';
            input.value = '';
        } else {
            errDiv.style.display = 'none';
        }
    }
</script>
@endsection
