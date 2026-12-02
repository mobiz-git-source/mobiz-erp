@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
<style>
    .form-group label {
  font-size: 0.875rem;
  line-height: 1.4rem;
  vertical-align: top;
  margin-bottom: -0.5rem;
    }

  /* ✅ This app runs Bootstrap 5, but the rest of the codebase (e.g.
     new.blade.php, advance-allocation.blade.php) uses .text-right rather
     than BS5's .text-end, with this same manual fallback rule. Matching
     that convention here rather than .text-end, which this app's compiled
     CSS doesn't reliably style. */
  .text-right {
    text-align: right !important;
  }

  /* Compact, card-styled invoice table — mirrors new.blade.php */
  .invoice-table-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
  }
  .invoice-table-card table { margin-bottom: 0; }
  .invoice-table-card thead th {
    background: #f8fafc;
    color:var(--mz-th-color);
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-weight: 700;
    border-bottom: 2px solid #e2e8f0;
    padding: 0.55rem 0.75rem;
    white-space: nowrap;
  }
  .invoice-table-card tbody td {
    padding: 0.4rem 0.75rem;
    vertical-align: middle;
    border-color: #f1f5f9;
    font-size: 0.85rem;
  }
  .invoice-table-card tbody tr {
    transition: background-color 0.12s ease-in;
  }
  .invoice-table-card tbody tr:hover { background-color: #f8fafc; }
  .invoice-table-card tbody tr.row-active { background-color: #eff6ff; }
  .amount-figure {
    font-variant-numeric: tabular-nums;
    font-weight: 500;
  }
  .badge-dr, .badge-cr {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    margin-left: 0.4rem;
    letter-spacing: 0.03em;
    vertical-align: middle;
  }
  .badge-dr { background: #eef2ff; color: #4338ca; }
  .badge-cr { background: #fef2f2; color: #b91c1c; }
  /* Collected Amount: magnitude-only input + fixed Dr/Cr badge, same
     pattern as new.blade.php — the actual signed value goes to a hidden
     field that's what actually gets submitted. */
  .collected-amount-wrap {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    justify-content: flex-end;
    width: 100%;
  }
  .collected-direction-badge {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    letter-spacing: 0.03em;
    flex-shrink: 0;
  }
  .collected-amount-input {
    max-width: 120px;
    text-align: right;
    font-variant-numeric: tabular-nums;
    padding: 0.25rem 0.5rem;
    height: calc(1.5em + 0.5rem + 2px);
    font-size: 0.85rem;
  }
  input[type=number].collected-amount-input::-webkit-outer-spin-button,
  input[type=number].collected-amount-input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number].collected-amount-input {
    -moz-appearance: textfield;
  }
</style>
<div class="main-panel mz-panel">
    <div class="content-wrapper">
  <div class="mz ap-form">
              <div class="mz-hero">
                <div><h1>Allocate receipt {{ $collection->invoice_no }}</h1><p>Spread the collected amount over the invoices · balance must be 0 to save</p></div>
                <div class="mz-right">@include('partials.back-link', ['url' => url('group-cheque-collection')])</div>
              </div>
              <div class="mz-card">
                <div class="ap-body">
                    
                     <div class="row">
                    <!-- ══ Upload Modal ══════════════════════════════════════════ -->
                    <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
                      <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title" id="uploadModalLabel">Upload Invoices</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body">
                            <div class="mb-3">
                              <label for="invoice_file" class="form-label">Upload CSV File:</label>
                              <input type="file" id="invoice_file" accept=".csv" class="form-control">
                            </div>
                            <div class="mb-3">
                              <label for="invoiceTextarea" class="form-label">Or Invoice Numbers (comma-separated):</label>
                              <textarea id="invoiceTextarea" class="form-control" rows="3">{{ request('invoiceTextarea') }}</textarea>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" id="applyUploadBtn">Apply &amp; Filter</button>
                          </div>
                        </div>
                      </div>
                    </div>

                    <!-- Carries the applied invoice-number filter as a GET param; no visible fields here anymore -->
                    <form id="invoiceFilterForm" method="GET" action="{{ route('cheque.view', $collection->id) }}">
                        <input type="hidden" name="cheque_receipt_id" value="{{ $collection->id }}">
                        <input type="hidden" id="hiddenInvoiceTextarea" name="invoiceTextarea" value="{{ request('invoiceTextarea') }}">
                    </form>

                </div>
                    
@if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
@if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
<form class="form-sample"  action="{{ route('cheque-collection.store') }}" method="post" enctype="multipart/form-data" id="myForm" >
{{csrf_field()}}
<input type="hidden" name="cheque_receipt_id" value="{{$collection->id}}">
<input type="hidden" name="customer_group_id" value="{{$collection->customer_group_id}}">
<input type="hidden" name="rebet_id" value="{{ $rebetVoucher->id ?? 0 }}" />

<div class="row">
    <div class="col-md-2">
        <div class="form-group">
            <label class="col-form-label required">Collection Amount</label>
            <input type="text" class="form-control" name="amount" id="amount" required="true" value="{{$collection->amount}}" readonly />
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label class="col-form-label required">Allocated Amount</label>
            <input type="text" class="form-control" name="allocated_amount" id="allocated_amount" required="true"  value="{{ $allocatedAmount }}" readonly />
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label class="col-form-label required">Rebate Amount</label>
            <input type="text" class="form-control" name="rebet_amount" id="rebet_amount" value="{{ optional($rebetVoucher)->total_amount - optional($rebetVoucher)->paid_amount ?? 0 }}" readonly />
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label class="col-form-label required">Balance Amount</label>
            <input type="text" class="form-control" name="balance_amount" id="balance_amount" value="{{$collection->amount - $allocatedAmount -  optional($rebetVoucher)->total_amount - optional($rebetVoucher)->paid_amount ?? 0}}" readonly />
            <input type="hidden" id="original_balance_amount" value="{{ $collection->amount -  optional($rebetVoucher)->total_amount - optional($rebetVoucher)->paid_amount ?? 0 }}">
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label class="col-form-label required">Round Off</label>
            <input type="text" class="form-control" name="round_off" id="round_off" />
        </div>
    </div>
</div>
<div class="form-group">
  <label class="required">Narration</label>
  <input type="text" class="form-control" name="narration">
</div>
<div class="submitbutton d-flex gap-2 justify-content-end" style="margin:10px 0 14px">
                    <button type="button" class="btn btn-secondary mb-2" data-bs-toggle="modal" data-bs-target="#uploadModal">
                      <i class="mdi mdi-upload"></i> Upload
                    </button>
                    <a href="{{ route('cheque.view', $collection->id) }}" id="resetFilter" class="btn btn-secondary mb-2">Reset</a>
                    <button type="submit" class="btn btn-primary mb-2 submit"><i class="mdi mdi-content-save"></i> Save allocation


</button>
                    </div>
                      </div>
                 <input type="hidden" name="filter" id="filter" value="{{$filter}}">

                  <p class="card-description">
                
                  </p>
                  @php
                    // ✅ Renders an amount as an unsigned figure with a Dr/Cr
                    // badge instead of a raw +/- sign — matches new.blade.php.
                    $drCr = function ($value) {
                        $formatted = number_format(abs($value), 2);
                        $isCredit = $value < 0;
                        $badgeClass = $isCredit ? 'badge-cr' : 'badge-dr';
                        $badgeText = $isCredit ? 'CR' : 'DR';
                        return '<span class="amount-figure">' . $formatted . '</span><span class="' . $badgeClass . '">' . $badgeText . '</span>';
                    };
                  @endphp
                  <div class="table-responsive invoice-table-card">
                    <div style="display:flex;justify-content:flex-end;padding:8px 10px;border-bottom:1px solid var(--line)"><button type="button" class="mz-btn" onclick="exportTableToExcel()"><i class="mdi mdi-file-excel"></i> Excel</button></div>
                  <table class="table table-bordered">
        <thead>
            <tr>
                <th>#</th>
                @if($collection->payment_type!='Individual')
                <th>Customer Name</th>
                @endif
                <th>Invoice Number</th>
                <th>Invoice Date</th>
                <th>Narration</th>
                <th class="text-right">Invoice Amount</th>
                <th class="text-right">Balance</th>
                <th class="text-right">Collected Amount</th>
              
            </tr>
        </thead>
        <tbody>
@php $slno = 1; @endphp
            @foreach($customerGroupCustomers as $customerGroupCustomer)
            @if($collection->payment_type=='Individual')
            @foreach($customerGroupCustomer->invoices as $invoice)
                @php
                    $rowBal = $invoice->amount - $invoice->paid;
                    $isCreditRow = $invoice->amount < 0;
                @endphp
                <tr data-invoice-row="{{ $invoice->id }}">
                    <td>{{ $slno++ }}</td>
                    <td>{{ $invoice->invoice_no}}</td>
                    <td>{{ sys_date($invoice->invoice_date) }}</td>
                    <td>{{ $invoice->narration }}</td>
                    <td class="text-right">{!! $drCr($invoice->amount) !!}</td>
                    <td class="text-right">
                        {!! $drCr($rowBal) !!}
                        <input type="hidden" class="form-control balance" name="balance[{{ $invoice->id }}]" value="{{ $rowBal }}">
                    </td>
                    <td class="text-right">
                        <input type="hidden" class="form-control invoice-type" name="invoice_type[{{ $invoice->id }}]" value="{{ $invoice->invoice_type}}">
                        <div class="collected-amount-wrap">
                            <span class="{{ $isCreditRow ? 'badge-cr' : 'badge-dr' }} collected-direction-badge">{{ $isCreditRow ? 'CR' : 'DR' }}</span>
                            <input type="number" class="form-control form-control-sm collected-amount-input" min="0" step="any" value="0" data-direction="{{ $isCreditRow ? '-1' : '1' }}">
                            <input type="hidden" class="collected-amount" name="collected_amount[{{ $invoice->id }}]" value="0">
                        </div>
                    </td>
                </tr>
                  @endforeach
            @else
            @if($customerGroupCustomer->customer && $customerGroupCustomer->customer->invoices)
    @foreach($customerGroupCustomer->customer->invoices as $invoice)
        @php
            $rowBal = $invoice->amount - $invoice->paid;
            $isCreditRow = $invoice->amount < 0;
        @endphp
        <tr data-invoice-row="{{ $invoice->id }}">
            <td>{{ $slno++ }}</td>
            <td>{{ $customerGroupCustomer->customer->name }}</td>
            <td>{{ $invoice->invoice_no }}</td>
            <td>{{ sys_date($invoice->invoice_date) }}</td>
            <td>{{ $invoice->narration }}</td>
            <td class="text-right">{!! $drCr($invoice->amount) !!}</td>
            <td class="text-right">
                {!! $drCr($rowBal) !!}
                <input type="hidden" class="form-control balance" name="balance[{{ $invoice->id }}]" value="{{ $rowBal }}">
            </td>
            <td class="text-right">
                <input type="hidden" class="form-control invoice-type" name="invoice_type[{{ $invoice->id }}]" value="{{ $invoice->invoice_type }}">
                <div class="collected-amount-wrap">
                    <span class="{{ $isCreditRow ? 'badge-cr' : 'badge-dr' }} collected-direction-badge">{{ $isCreditRow ? 'CR' : 'DR' }}</span>
                    <input type="number" class="form-control form-control-sm collected-amount-input" min="0" step="any" value="0" data-direction="{{ $isCreditRow ? '-1' : '1' }}">
                    <input type="hidden" class="collected-amount" name="collected_amount[{{ $invoice->id }}]" value="0">
                </div>
            </td>
        </tr>
    @endforeach
@endif

                      @endif
                  @endforeach
                </tbody>
                     </table>
                  </div>
                 
</form>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
function exportTableToExcel() {
    const table = document.querySelector(".invoice-table-card table");
    const workbook = XLSX.utils.table_to_book(table, { sheet: "Sheet1" });
    XLSX.writeFile(workbook, "GroupChequeCollection.xlsx");
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var amountEl       = document.getElementById('amount');
    var allocatedEl     = document.getElementById('allocated_amount');
    var balanceEl        = document.getElementById('balance_amount');
    var rebetEl           = document.getElementById('rebet_amount');
    var roundOffEl         = document.getElementById('round_off');
    var filterEl             = document.getElementById('filter');
    var myForm                = document.getElementById('myForm');

    // ── Amount calculations ─────────────────────────────────────────
    // Sums the HIDDEN signed .collected-amount fields (never the visible
    // magnitude inputs, which are always >= 0) to work out Allocated and
    // Balance, and highlights any row currently being collected against.
    function calculateAmounts() {
        var totalCollected = 0;

        document.querySelectorAll('.collected-amount').forEach(function (input) {
            var value = parseFloat(input.value) || 0;
            totalCollected += value;

            var row = input.closest('tr[data-invoice-row]');
            if (row) row.classList.toggle('row-active', value !== 0);
        });

        var totalAmount = parseFloat(amountEl.value) || 0;
        var rbtAmount   = parseFloat(rebetEl.value) || 0;
        var roundOff    = parseFloat(roundOffEl.value) || 0;
        var balance     = totalAmount - (totalCollected - rbtAmount) - roundOff;

        allocatedEl.value = totalCollected.toFixed(2);
        balanceEl.value   = balance.toFixed(2);
    }

    // ── Collected Amount: magnitude-only input + fixed Dr/Cr badge ─────
    // The user only ever types "how much am I collecting against this
    // invoice" (always >= 0); this reads that magnitude, clamps it to the
    // row's available balance, and writes the correctly-SIGNED value into
    // the row's hidden .collected-amount field, which is what actually
    // gets submitted and summed.
    function syncCollectedAmount(input, isBlur) {
        var row              = input.closest('tr');
        var direction        = parseFloat(input.dataset.direction) || 1;
        var balanceSigned    = parseFloat(row.querySelector('.balance').value) || 0;
        var maxMagnitude     = Math.abs(balanceSigned);

        var magnitude = parseFloat(input.value);
        if (isNaN(magnitude) || magnitude < 0) magnitude = 0;

        var wasClamped = false;
        if (magnitude > maxMagnitude) {
            magnitude = maxMagnitude;
            wasClamped = true;
        }

        // Only rewrite the visible input when clamping kicks in or on
        // blur (final formatting) — not on every keystroke, or typing
        // "200" would keep turning into "2.00" after the first digit.
        if (wasClamped || isBlur) {
            input.value = magnitude === 0 ? '0' : magnitude.toFixed(2);
        }
        row.querySelector('.collected-amount').value = (magnitude * direction).toFixed(2);
    }

    document.querySelectorAll('.collected-amount-input').forEach(function (input) {
        input.addEventListener('keyup',  function () { syncCollectedAmount(this, false); calculateAmounts(); });
        input.addEventListener('change', function () { syncCollectedAmount(this, false); calculateAmounts(); });
        input.addEventListener('blur',   function () { syncCollectedAmount(this, true);  calculateAmounts(); });

        // Click to auto-fill the full remaining balance (magnitude only —
        // the direction badge already shows Dr/Cr).
        input.addEventListener('click', function () {
            var row           = this.closest('tr');
            var balanceSigned = parseFloat(row.querySelector('.balance').value) || 0;
            this.value = Math.abs(balanceSigned).toFixed(2);
            syncCollectedAmount(this, true);
            calculateAmounts();
        });

        // Prevent arrow keys / scroll wheel from silently changing values
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') e.preventDefault();
        });
        input.addEventListener('wheel', function () { this.blur(); });
    });

    roundOffEl.addEventListener('keyup', calculateAmounts);
    roundOffEl.addEventListener('change', calculateAmounts);
    roundOffEl.addEventListener('blur', calculateAmounts);

    // If a filter was applied, auto-fill every visible row's Collected
    // Amount with its full balance (same behaviour as before).
    if (filterEl.value === 'Yes') {
        document.querySelectorAll('.collected-amount-input').forEach(function (input) {
            var row           = input.closest('tr');
            var balanceSigned = parseFloat(row.querySelector('.balance').value) || 0;
            input.value = Math.abs(balanceSigned).toFixed(2);
            syncCollectedAmount(input, true);
        });
    }

    calculateAmounts();

    myForm.addEventListener('submit', function (e) {
        var balanceAmount = parseFloat(balanceEl.value) || 0;
        if (balanceAmount !== 0) {
            e.preventDefault();
            alert('Please allocate the full amount before saving.');
        }
    });
});
</script>
<script>
// ── CSV upload inside modal ─────────────────────────────────────
document.getElementById('invoice_file').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const text = e.target.result;
        const lines = text.split(/\r?\n/);
        const cleaned = lines.map(line => line.trim()).filter(line => line !== "");
        document.getElementById('invoiceTextarea').value = cleaned.join(", ");
    };
    reader.readAsText(file);
});

// ── Apply & Filter from modal ───────────────────────────────────
document.getElementById('applyUploadBtn').addEventListener('click', function () {
    document.getElementById('hiddenInvoiceTextarea').value =
        document.getElementById('invoiceTextarea').value;
    var modal = bootstrap.Modal.getInstance(document.getElementById('uploadModal'));
    if (modal) modal.hide();
    document.getElementById('invoiceFilterForm').submit();
});

document.getElementById('resetFilter').addEventListener('click', function () {
    document.querySelectorAll("table tbody tr").forEach(row => {
        row.style.display = "";
    });
    document.getElementById('invoiceTextarea').value = '';
    document.getElementById('hiddenInvoiceTextarea').value = '';
    document.getElementById('invoice_file').value = '';
});
</script>



@endsection
