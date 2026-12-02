@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Confirmed GRNs</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif
                    
                    @if(Session::has('success'))
                        <script>
                            alert("{{ Session::get('success') }}");
                        </script>
                    @endif

                    @if(Session::has('error'))
                        <script>
                            alert(@json(strip_tags(Session::get('error'))));
                        </script>
                    @endif

                    {{-- Un Confirm is a POST (it reverses stock); the buttons below submit this form --}}
                    <form id="unconfirmForm" method="POST" action="" style="display:none">
                        @csrf
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>GRN No</th>
                                    <th>Ref No</th>
                                    <th>Supplier</th>
                                    <th>Warehouse</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                    <th>Narration</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(count($purchase) > 0)
                                    @foreach($purchase as $key => $purchaseItem)
                                        <tr>
                                            <td class="name">{{$purchaseItem->in_date}} {{$purchaseItem->in_time}}</td>
                                            <td class="name">{{$purchaseItem->invoice_no}}</td>
                                            <td class="name">{{$purchaseItem->ref_no}}</td>
                                            <td class="name">
                                                @if($purchaseItem->supplier)
                                                    @foreach($purchaseItem->supplier as $sup){{$sup->name}} @endforeach
                                                @endif
                                            </td>
                                            <td class="name">
                                                @if($purchaseItem->warehouse)
                                                    @foreach($purchaseItem->warehouse as $wh){{$wh->name}} @endforeach
                                                @endif
                                            </td>
                                            <td class="name">{{$purchaseItem->grand_total}}</td>
                                            <td>
                                                <a class="btn btnsmall btn-outline-secondary btn-icon-text" href="{{ url('purchase-grn.view', $purchaseItem->id) }}">View</a>
                                                
                                                @php
                                                    $itemsData = [];
                                                    if(isset($purchaseItem->grnDetails) && count($purchaseItem->grnDetails) > 0) {
                                                        foreach($purchaseItem->grnDetails as $detail) {
                                                            $itemsData[] = [
                                                                'product_id' => $detail->item_id,
                                                                'quantity' => $detail->quantity,
                                                                'batch_code' => $detail->batch_code ?? '',
                                                                'expiry' => $detail->expiry ?? '1900-01-01'
                                                            ];
                                                        }
                                                    }
                                                @endphp

                                                <a 
                                                    class="btn btn-sm btn-outline-danger unconfirm-btn" 
                                                    href="{{ route('purchase-grn.unconfirm', $purchaseItem->id) }}"
                                                    data-warehouse-id="{{ $purchaseItem->warehouse_id }}"
                                                    data-store-id="{{ $purchaseItem->store_id ?? Auth::user()->store_id }}"
                                                    data-items='{{ json_encode($itemsData) }}'
                                                    data-grn-id="{{ $purchaseItem->id }}"
                                                >
                                                    Un Confirm
                                                </a>
                                            </td>
                                            <td class="name">{{$purchaseItem->narration}}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="8">Sorry, No Records found!</td>
                                    </tr>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function () {
    $('#value-table').DataTable({ ordering: false });
});
</script>

<script>
// Submit the unconfirm as POST (was a plain GET link)
function submitUnconfirm(url) {
    const form = document.getElementById('unconfirmForm');
    form.action = url;
    form.submit();
}

$(document).ready(function () {

    $('.unconfirm-btn').on('click', function (e) {
        e.preventDefault();

        const url    = $(this).attr('href');
        const $btn   = $(this);
        const grnId  = $btn.data('grn-id');

        if (typeof Swal === 'undefined') {
            if (confirm('Unconfirm this GRN? This will reverse stock.')) submitUnconfirm(url);
            return;
        }

        $btn.html('<i class="mdi mdi-loading mdi-spin"></i> Checking...').prop('disabled', true);

        // ── Call the dedicated check endpoint that also returns downstream
        //    transaction detail (which invoice consumed the purchased stock).
        $.ajax({
            url: '{{ url('purchase-grn/check-unconfirm') }}/' + grnId,
            type: 'GET',
            dataType: 'json',
            success: function (response) {

                if (response.success) {
                    // ── Stock available → show confirmation dialog ──────────
                    Swal.fire({
                        title: 'Confirm Un-Confirm',
                        text: 'Are you sure you want to unconfirm this GRN? This will reverse the stock.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Yes, unconfirm it!',
                        cancelButtonText: 'Cancel'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            $btn.html('<i class="mdi mdi-loading mdi-spin"></i> Unconfirming...');
                            submitUnconfirm(url);
                        } else {
                            $btn.html('Un Confirm').prop('disabled', false);
                        }
                    });

                } else {
                    // ── Stock not available → show shortage + downstream info ──
                    let html = '<p style="margin-bottom:10px;">The following items cannot be reversed because their stock was consumed or transferred after this GRN was confirmed.</p>';

                    if (response.shortages && response.shortages.length > 0) {
                        response.shortages.forEach(function (s) {

                            let batchLabel = s.batch_code ? ' <small>(Batch: ' + s.batch_code + ')</small>' : '';
                            html += '<div style="background:#f8d7da;border:1px solid #f5c6cb;border-radius:6px;padding:10px 12px;margin:8px 0;text-align:left;">';
                            html += '<strong style="color:#721c24;">' + s.product_name + '</strong>' + batchLabel + '<br>';
                            html += '<span style="color:#856404;font-size:13px;">Balance: ' + s.available + ' &nbsp;|&nbsp; Need to reverse: ' + s.required + '</span>';

                            if (s.transactions && s.transactions.length > 0) {
                                html += '<div style="margin-top:8px;padding-top:6px;border-top:1px solid #f5c6cb;">';
                                html += '<small style="color:#495057;font-weight:600;">Transactions to reverse first (newest first):</small>';
                                html += '<table style="width:100%;font-size:12px;margin-top:4px;border-collapse:collapse;">';
                                html += '<tr style="background:#f1f1f1;"><th style="padding:3px 6px;text-align:left;">Invoice</th><th style="padding:3px 6px;text-align:left;">Type</th><th style="padding:3px 6px;text-align:right;">Qty</th><th style="padding:3px 6px;text-align:left;">Date</th></tr>';

                                // Sort newest first
                                let txs = [...s.transactions].reverse();
                                txs.forEach(function (tx) {
                                    let qty = tx.out_qty + (tx.unit ? ' ' + tx.unit : '');
                                    let exp = tx.expiry ? ' <small>exp:' + tx.expiry + '</small>' : '';
                                    html += '<tr style="border-bottom:1px solid #f5c6cb;">';
                                    html += '<td style="padding:3px 6px;"><strong>' + tx.invoice_number + '</strong>' + exp + '</td>';
                                    html += '<td style="padding:3px 6px;color:#6c757d;">' + tx.transaction_type + '</td>';
                                    html += '<td style="padding:3px 6px;text-align:right;">' + qty + '</td>';
                                    html += '<td style="padding:3px 6px;color:#6c757d;">' + tx.date + '</td>';
                                    html += '</tr>';
                                });
                                html += '</table></div>';
                            } else {
                                html += '<br><small style="color:#6c757d;">No downstream transactions found — contact support.</small>';
                            }

                            // Same-batch-different-expiry advisory note
                            if (s.same_batch_diff_expiry) {
                                html += '<div style="background:#fff3cd;border:1px solid #ffc107;border-radius:4px;padding:8px 12px;margin-top:8px;font-size:12px;color:#856404;">';
                                html += '<strong>&#9888; Stock Bucket Mismatch:</strong><br>' + s.same_batch_diff_expiry;
                                html += '</div>';
                            }

                            html += '</div>';
                        });
                    }

                    html += '<p style="margin-top:10px;font-size:12px;color:#6c757d;">Reverse the above transactions (newest first), then retry Un-Confirm.</p>';

                    Swal.fire({
                        title: '⚠️ Cannot Un-Confirm',
                        html: html,
                        icon: 'error',
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'OK',
                        width: '600px'
                    });

                    $btn.html('Un Confirm').prop('disabled', false);
                }
            },
            error: function (xhr) {
                let msg = 'Failed to check stock. Please try again.';
                try {
                    if (xhr.responseJSON && xhr.responseJSON.error) msg = xhr.responseJSON.error;
                } catch (e) {}

                Swal.fire({ title: 'Error!', text: msg, icon: 'error', confirmButtonColor: '#d33' });
                $btn.html('Un Confirm').prop('disabled', false);
            }
        });
    });
});
</script>

@endsection