<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Receipt Voucher</title>
    <style>
        @media print {
            @page { size: A4; margin: 1cm; }

            #buttons { display: none; }
            body { font-size: 10pt; background: #fff !important; padding: 0 !important; }

            table.items, table.items th, table.items td { border: 1px solid #000 !important; }
            table.items th, table.items td { background: none !important; color: #000 !important; }

            /* meta-table (Party/Reference No/Payment Type/Date/etc.) must
               stay borderless in print, matching the screen layout — the
               old blanket `table, th, td { border: 1px solid #000 }` rule
               above used to catch this table too, turning plain text rows
               into a boxed grid only when printed. */
            .meta-table, .meta-table td { border: none !important; }

            /* FIXED: was a fixed width:21cm, which doesn't reliably match
               the actual printable area once the browser's own page
               margins are applied — could print smaller than the page or
               get clipped depending on paper size/margin settings. With
               @page margin set explicitly above, 100% here fills exactly
               the real printable width every time. */
            .container {
                width: 100% !important;
                min-height: auto !important;
                box-shadow: none !important;
                margin: 0 !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }
        }

        body {
            font-family: Verdana, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 24px 0;
            color: #222;
            background: #e9ecef;
            min-height: 100vh;
        }

        .container {
            width: 21cm;
            min-height: 29.7cm;
            margin: 0 auto;
            padding: 1cm;
            background: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
            border-radius: 6px;
            box-sizing: border-box;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .header h3 { margin: 0 0 4px 0; }
        .header pre { margin: 0; font-family: Verdana, sans-serif; }

        .logo { text-align: right; }

        .doc-title {
            text-align: center;
            margin: 10px 0 20px;
            font-size: 18px;
            letter-spacing: 0.5px;
        }

        .meta-table {
            width: 100%;
            border: none;
            margin-bottom: 12px;
            font-size: 13px;
        }
        .meta-table td { border: none; padding: 3px 0; }

        .paid-amount-box {
            background: #f4f4f4;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
        }

        table.items th, table.items td {
            border: 1px solid #999;
            padding: 6px 8px;
        }

        table.items thead th {
            background-color: #eee;
            font-weight: bold;
            text-align: left;
        }

        .text-left   { text-align: left; }
        .text-right  { text-align: right; }
        .text-center { text-align: center; }

        .round-off-row td, .round-off-row th {
            border-top: 1px solid #000;
            background: #fafafa;
        }

        .grand-total-row th {
            border-top: 2px solid #000;
            font-weight: bold;
            background-color: #f0f0f0;
            padding: 8px;
        }

        #buttons button {
            padding: 8px 15px;
            margin: 5px 5px 5px 0;
            cursor: pointer;
            border: none;
            border-radius: 4px;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h3>{{$store->name ?? 'STORE NAME'}}</h3>
                <pre style="font-size: 12px;">{{ $store->address ?? 'Store Address Line 1, City, Country' }}</pre>
            </div>
            <div class="logo">
                <img src="{{ config('app.asset_base_url', '') }}/uploads/store/{{$store->logo ?? 'default-logo.png'}}" style="width: 5cm; height: 2cm;" alt="Logo" onerror="this.style.display='none'">
            </div>
        </div>

        @if(isset($payments->payment_type) && $payments->payment_type == 'Cash')
            <h2 class="doc-title">Cash Payment</h2>
        @else
            <h2 class="doc-title">Bank Payment</h2>
        @endif

        <table class="meta-table">
            <tr>
                <td class="text-left">Party: <strong>{{$payee->name ?? 'N/A'}}</strong></td>
                <td class="text-right">Reference No: <strong>{{$payments->voucher_no ?? 'N/A'}}</strong></td>
            </tr>
            <tr>
                <td class="text-left">Payment Type: {{$payments->payment_type ?? 'N/A'}}</td>
                <td class="text-right">Date: <strong>{{ sys_date($payments->in_date ?? date('Y-m-d')) }}</strong></td>
            </tr>

            @if(isset($payments->payment_type) && $payments->payment_type == 'Cheque')
                <tr>
                    <td colspan="2" class="text-left">
                        Cheque Date: {{ sys_date($payments->cheque_date ?? '') }} &nbsp;|&nbsp; Cheque No: {{$payments->cheque_no ?? ''}}
                    </td>
                </tr>
            @endif

            @if(!empty($payments->narration))
                <tr>
                    <td colspan="2" class="text-left">Narration: <strong>{{ $payments->narration }}</strong></td>
                </tr>
            @endif
        </table>

        @php
            // "Paid amount" here used to show $payments->doc_amount, which
            // is just the raw document amount entered on the form (e.g. the
            // expense amount BEFORE VAT and before round off) — not what
            // was actually paid. It never matched the Grand Total in the
            // table below, and for an Expense payment it was missing VAT
            // and round off entirely (330 shown instead of the true 345
            // that left the bank). Computed here using the exact same
            // three-branch logic as $finalGrandTotal further down, so this
            // box and the Grand Total row always agree.
            $isExpenseHeader = isset($payments->account_type) && $payments->account_type === 'Expense';
            $roundOffHeader = $payments->round_off ?? 0;

            if ($isExpenseHeader) {
                $headerPaidAmount = ($payments->local_amount ?? 0) + ($payments->vat_amount ?? 0) + $roundOffHeader;
            } elseif (isset($accountsPaymentAllocation) && count($accountsPaymentAllocation) > 0) {
                // UPDATED: with allocations, Bank/PDC posts the raw typed
                // amount (local_amount) — NOT the allocation total, which
                // can differ from it by exactly round_off (that gap is
                // Round Off's own account, shown separately below). The
                // actual cash paid is local_amount.
                $headerPaidAmount = ($payments->local_amount ?? 0);
            } else {
                $headerPaidAmount = ($payments->local_amount ?? 0) + $roundOffHeader;
            }
        @endphp

        <div class="paid-amount-box">
            <strong>Paid amount: {{ number_format($headerPaidAmount, $currencyDecimals ?? 2) }}</strong>
            @if(($payments->round_off ?? 0) != 0)
                &nbsp;|&nbsp; <strong>Round off: {{ number_format($payments->round_off,$currencyDecimals ?? 2) }}</strong>
            @endif
        </div>

        <div class="table-responsive">
            <table class="items">
                <thead>
                    <tr>
                        <th class="text-left" style="width:4%">No</th>
                        @if(isset($payments->account_type) && $payments->account_type === 'Expense')
                            <th class="text-left">Description</th>
                            <th class="text-right">Expense amount</th>
                            <th class="text-right">Vat amount</th>
                            <th class="text-right">Round off</th>
                            <th class="text-right">Total amount</th>
                        @else
                            <th class="text-left">Reference date</th>
                            <th class="text-left">Reference no</th>
                            <th class="text-left">Other reference</th>
                            <th class="text-right">Amount</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totalAmount = 0;
                        $expenseAmount = 0;
                        $vatAmount = 0;
                        $roundOffValue = 0;
                        $isExpense = isset($payments->account_type) && $payments->account_type === 'Expense';
                    @endphp

                    @if($isExpense)
                        @php
                            $expenseAmount = $payments->local_amount ?? 0;
                            $vatAmount = $payments->vat_amount ?? 0;
                            $roundOffValue = $payments->round_off ?? 0;
                            $totalAmount = ($payments->total_amount ?? ($expenseAmount + $vatAmount + $roundOffValue));
                        @endphp
                        <tr>
                            <td class="text-left">1</td>
                            <td class="text-left">{{ $payments->narration ?? 'Expense payment' }}</td>
                            <td class="text-right">{{ number_format($expenseAmount, $currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($vatAmount, $currencyDecimals ??2) }}</td>
                            <td class="text-right">{{ number_format($roundOffValue,$currencyDecimals ?? 2) }}</td>
                            <td class="text-right">{{ number_format($totalAmount,$currencyDecimals ?? 2) }}</td>
                        </tr>

                    @elseif(isset($accountsPaymentAllocation) && count($accountsPaymentAllocation) > 0)

                        @foreach($accountsPaymentAllocation as $key=>$allocation)
                            @php
                                // FIXED: was always $payments->narration —
                                // the payment's own single narration field,
                                // identical on every row regardless of which
                                // invoice it's for. The controller already
                                // computes a real PER-INVOICE reference
                                // (getReferenceNumber(), attached to
                                // $allocation->outstanding->ref_no) but this
                                // blade never read it — confirmed as the
                                // actual cause of "Other Reference" showing
                                // "-" on PM6704/PI3290, independent of the
                                // controller-side wrong-table fix (which was
                                // a real, separate bug, just not the one
                                // driving this specific symptom). Now uses
                                // the invoice's own reference when the
                                // controller found one, only falling back to
                                // the payment's narration when it didn't.
                                $otherReference = $payments->narration ?? '-';
                                $invoiceDate = '';
                                $invoiceNo = '';

                                if ($allocation->outstanding) {
                                    $outstanding = $allocation->outstanding;
                                    $invoiceDate = $outstanding->invoice_date ??
                                                  $outstanding->created_at ??
                                                  $outstanding->date ?? '';
                                    $invoiceNo = $outstanding->invoice_no ??
                                                $outstanding->voucher_no ??
                                                'REF-' . $outstanding->id;

                                // FIXED: was checking $outstanding->ref_no
                                // here — but $outstanding is
                                // $allocation->outstanding, which is
                                // intercepted by the model's
                                // getOutstandingAttribute() accessor (see
                                // controller-side note) and can never carry
                                // ref_no. The controller now attaches the
                                // computed reference directly to
                                // $allocation itself instead, which isn't
                                // intercepted by anything.
                                    if (!empty($allocation->computed_ref_no)) {
                                        $otherReference = $allocation->computed_ref_no;
                                    }
                                } else {
                                    $invoiceDate = $allocation->invoice_date ?? $payments->in_date ?? '';
                                    $invoiceNo = $allocation->invoice_no ?? $allocation->reference_no ?? 'ALLOC-' . ($allocation->id ?? '');
                                }

                                $totalAmount += -1 * $allocation->paid_amount;
                            @endphp

                            <tr id="{{$allocation->id ?? ''}}">
                                <td class="text-left">{{ $key + 1 }}</td>
                                <td class="text-left">{{ $invoiceDate ? sys_date($invoiceDate) : '' }}</td>
                                <td class="text-left">{{ $invoiceNo }}</td>
                                <td class="text-left">{{ $otherReference }}</td>
                                <td class="text-right">{{ number_format(-1 * $allocation->paid_amount,$currencyDecimals ?? 2) }}</td>
                            </tr>
                        @endforeach

                        @php
                            $roundOffValue = $payments->round_off ?? 0;
                        @endphp

                    @elseif(isset($payments->is_advance) && $payments->is_advance == 1)

                        @php
                            $totalAmount = $payments->local_amount ?? 0;
                            $otherReference = $payments->narration ?? 'Advance payment';
                            $roundOffValue = $payments->round_off ?? 0;
                        @endphp

                        <tr>
                            <td class="text-left">1</td>
                            <td class="text-left">{{ sys_date($payments->in_date ?? '') }}</td>
                            <td class="text-left">Advance</td>
                            <td class="text-left">{{ $otherReference }}</td>
                            <td class="text-right">{{ number_format($payments->local_amount ?? 0,$currencyDecimals ?? 2) }}</td>
                        </tr>

                    @else
                        @php
                            $totalAmount = $payments->local_amount ?? 0;
                            $roundOffValue = $payments->round_off ?? 0;
                        @endphp
                        <tr>
                            <td class="text-left">1</td>
                            <td class="text-left">{{ sys_date($payments->in_date ?? '') }}</td>
                            <td class="text-left">{{ $payments->voucher_no ?? '' }}</td>
                            <td class="text-left">{{ $payments->narration ?? 'Payment' }}</td>
                            <td class="text-right">{{ number_format($payments->local_amount ?? 0,$currencyDecimals ?? 2) }}</td>
                        </tr>
                    @endif
                </tbody>

                @php
                    // FIXED: was one shared formula
                    // ($subtotalExcludingRoundOff - $roundOffValue) applied
                    // to every branch — but each branch's relationship to
                    // round_off is different:
                    if ($isExpense) {
                        // The row's own "Total amount" cell already computes
                        // expenseAmount + vatAmount + roundOffValue (added
                        // once) — the footer must match that, not
                        // recompute a different number by subtracting
                        // round off from (expense+vat) instead.
                        $finalGrandTotal = $expenseAmount + $vatAmount + $roundOffValue;
                    } elseif (isset($accountsPaymentAllocation) && count($accountsPaymentAllocation) > 0) {
                        // UPDATED: with allocations, Bank/PDC posts the raw
                        // typed amount (local_amount) — NOT the allocation
                        // total. The invoice amounts being cleared (summed
                        // in $totalAmount, shown per-row above) are real,
                        // independent figures that can differ from the cash
                        // actually paid by exactly round_off, with Round
                        // Off itself absorbing the gap as its own account
                        // (shown separately, next to Paid amount, above).
                        // The actual cash figure — what this receipt is
                        // really "for" — is local_amount.
                        $finalGrandTotal = ($payments->local_amount ?? 0);
                    } else {
                        // Advance / plain payment: local_amount genuinely
                        // excludes round_off, so it needs to be added
                        // exactly once to reach the true final total.
                        $finalGrandTotal = ($payments->local_amount ?? 0) + $roundOffValue;
                    }

                    $totalCols = $isExpense ? 6 : 5;
                @endphp

                <tfoot>
                    {{-- Round off is shown in the header above, next to
                         Paid amount, not repeated here. --}}
                    <tr class="grand-total-row">
                        <th colspan="{{ $totalCols - 1 }}" class="text-right">Total</th>
                        <th class="text-right">{{ number_format($finalGrandTotal,$currencyDecimals ?? 2) }}</th>
                    </tr>
                </tfoot>
            </table>

            {{-- Narration now shown in the header meta-table above, next to
                 the rest of the payment's identifying details, instead of
                 down here after the whole itemized table — removed the
                 duplicate that used to print it a second time in both
                 places. --}}
        </div>
    </div>

<div style="padding-left:18px" id="buttons">
    <button onclick="window.print(); return false" style="background: #007bff;">
        Print
    </button>

    @if(Request::get('destination'))
        <button onclick="window.location='{{URL::to(Request::get('destination'))}}'; return false" style="background: #6c757d;">
            Close
        </button>
    @else
        <button onclick="window.close(); return false" style="background: #6c757d;">
            Close
        </button>
    @endif
</div>

<script>
    @if(Request::get('autoPrint') == 'true')
        window.onload = function() {
            window.print();
        }
    @endif

    window.onafterprint = function() {
        @if(Request::get('autoClose') == 'true')
            setTimeout(function() {
                @if(Request::get('destination'))
                    window.location = '{{URL::to(Request::get('destination'))}}';
                @else
                    window.close();
                @endif
            }, 500);
        @endif
    };
</script>
</body>
</html>