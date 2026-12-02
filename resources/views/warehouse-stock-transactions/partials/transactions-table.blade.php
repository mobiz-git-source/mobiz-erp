<div id="transactionsContainer">
    @if($transactions && $transactions->count() > 0)
        <div class="table-responsive">
            <table class="table table-striped table-bordered" id="transactionsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Product</th>
                        <th>In Qty</th>
                        <th>Out Qty</th>
                        <th>Unit</th>
                        <th>Rate</th>
                        <th>Warehouse</th>
                        <th>Transaction Type</th>
                        <th>User</th>
                        <th>Batch Code</th>
                         <th>Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $index => $transaction)
                        <tr class="{{ $transaction->trashed() ? 'deleted' : '' }}">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $transaction->in_date ? date('d-m-Y', strtotime($transaction->in_date)) : '' }}</td>
                            <td>{{ $transaction->in_time ? date('h:i A', strtotime($transaction->in_time)) : '' }}</td>
                            <td>
                                @if($transaction->products->isNotEmpty())
                                    {{ $transaction->products->first()->name }}
                                @else
                                    Product ID: {{ $transaction->item_id }}
                                @endif
                            </td>
                            <td>
                                @if($transaction->in_qty > 0)
                                    <span class="text-success">{{ number_format($transaction->in_qty, 3) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($transaction->out_qty > 0)
                                    <span class="text-danger">{{ number_format($transaction->out_qty, 3) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($transaction->units->isNotEmpty())
                                    {{ $transaction->units->first()->name }}
                                @else
                                    {{ $transaction->unit }}
                                @endif
                            </td>
                            <td>{{ number_format($transaction->rate, 2) }}</td>
                            <td>
                                @if($transaction->warehouse->isNotEmpty())
                                    {{ $transaction->warehouse->first()->name }}
                                @else
                                    {{ $transaction->warehouse_id }}
                                @endif
                            </td>
                            <td>
                                <span
                               
                                 
                                 >
                                    {{ ucfirst($transaction->transaction_type) }}
                                </span>
                            </td>
                            <td>
                                @if($transaction->user->isNotEmpty())
                                    {{ $transaction->user->first()->name }}
                                @else
                                    {{ $transaction->user_id }}
                                @endif
                            </td>
                            <td>{{ $transaction->batch_code ?: '-' }}</td>
                             <td>{{ $transaction->expiry ?: '-' }}</td>
                            <td>
                                @if($transaction->trashed())
                                    <span class="badge badge-danger">Deleted</span>
                                @else
                                    <span class="badge badge-success">Active</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-secondary">
                        <th colspan="4" class="text-right">Total:</th>
                        <th>{{ number_format($transactions->sum('in_qty'), 2) }}</th>
                        <th>{{ number_format($transactions->sum('out_qty'), 2) }}</th>
                        <th colspan="7"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        @if($selectedProductId)
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> No transactions found for this product.
            </div>
        @else
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Please select a product to view its transactions.
            </div>
        @endif
    @endif
</div>