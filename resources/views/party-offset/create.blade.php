@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
  .po-link { margin-top:8px; padding:8px 10px; border:1px dashed #c7d2fe; border-radius:10px; background:#f8f9ff; font-size:.78rem; color:#475569; }
  .po-link-row { display:flex; gap:6px; align-items:center; margin:5px 0 3px; }
  .po-link-row select { flex:1; min-width:0; }
  .po-link small { color:#64748b; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Party Offset</h1></div><div class="mz-right"><a class="mz-hb" href="{{ route('supplier.index') }}"><i class="mdi mdi-truck-outline"></i> Suppliers</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <p class="text-muted">
                        Offsets a supplier's payable against the same party's receivable as a
                        customer, as one document with one GL reference. Select invoices on
                        BOTH sides below — the two totals must match exactly before this can
                        be submitted.
                    </p>

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('party-offset.store') }}" id="offset-form">
                        @csrf

                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="supplier_customer_id">Linked Supplier / Customer</label>
                                    <select name="supplier_customer_id" id="supplier_customer_id" class="form-control" required>
                                        <option value="">-- Select --</option>
                                        @foreach($links as $link)
                                            <option value="{{ $link->id }}">
                                                {{ $link->supplier->name ?? 'Supplier #'.$link->supplier_id }}
                                                &harr;
                                                {{ $link->customer->name ?? 'Customer #'.$link->customer_id }}
                                            </option>
                                        @endforeach
                                    </select>
                                    {{-- (2026-12-04) a supplier and customer that are not linked yet: link them on the supplier --}}
                                    <div class="po-link">
                                        <span>{{ $links->isEmpty() ? 'No supplier is linked to a customer yet.' : 'Not in the list?' }} Link a customer to a supplier:</span>
                                        <div class="po-link-row">
                                            <select id="poSupplier" class="form-control form-control-sm">
                                                <option value="">Choose the supplier…</option>
                                                @foreach($suppliers as $sup)<option value="{{ $sup->id }}">{{ $sup->name }}</option>@endforeach
                                            </select>
                                            <button type="button" class="btn btn-sm btn-outline-primary" id="poLinkBtn" disabled><i class="mdi mdi-link-variant"></i> Link customer</button>
                                            <button type="button" class="btn btn-sm btn-light" onclick="location.reload()" title="After linking and saving the supplier, reload this list"><i class="mdi mdi-refresh"></i></button>
                                        </div>
                                        <small>Opens the supplier in a new tab on <b>Link To Customer</b>: choose the customer, <b>Link Customer</b>, then <b>Update</b>. Come back and reload.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="form-label required">Date</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" required value="{{ old('in_date', date('Y-m-d')) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <div class="row">
                                      <div class="col-6">
                                    <label for="amount_display">Offset Amount</label>
                                    <input type="text" id="amount_display" class="form-control" readonly value="0.00">
                                      </div>
                                      <div class="col-6">
                                    {{-- (2026-12-08) payable selected minus receivable selected: what is still to be allocated --}}
                                    <label for="difference_display">Difference</label>
                                    <input type="text" id="difference_display" class="form-control" readonly value="{{ number_format(0, $currencyDecimals ?? 2) }}">
                                      </div>
                                    </div>
                                    <small id="difference_hint" class="form-text text-muted"></small>
                                    <input type="hidden" name="amount" id="amount" value="0">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="narration">Narration / Other Reference</label>
                                    <input type="text" name="narration" id="narration" class="form-control" value="{{ old('narration') }}">
                                </div>
                            </div>
                        </div>

                        {{-- Branch not used currently -- kept in the DOM (hidden) rather than
                             removed, so it's a one-line change to bring back if that changes.
                             Not marked required; store() validation is nullable to match. --}}
                        <div style="display:none">
                            <select name="branch_id" id="branch_id" class="form-control">
                                <option value="">-- Select --</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name ?? $branch->prefix }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="match-warning" class="alert alert-warning" style="display:none">
                            Payable and receivable selections do not match yet — both totals must be equal before this can be submitted.
                        </div>

                        <div id="invoice-pickers" style="display:none">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Payable (Supplier) Invoices <span class="badge badge-secondary" id="ap-total-badge">0.00</span></h5>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead>
                                                <tr>
                                                    <th></th>
                                                    <th>Invoice</th>
                                                    <th>Date</th>
                                                    <th>Narration / Other Reference</th>
                                                    <th style="text-align:right">Remaining</th>
                                                    <th style="text-align:right; width:120px">Allocate</th>
                                                </tr>
                                            </thead>
                                            <tbody id="ap-invoice-body">
                                                <tr><td colspan="6" class="text-center text-muted">Select a link above</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h5>Receivable (Customer) Invoices <span class="badge badge-secondary" id="ar-total-badge">0.00</span></h5>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead>
                                                <tr>
                                                    <th></th>
                                                    <th>Invoice</th>
                                                    <th>Date</th>
                                                    <th>Narration / Other Reference</th>
                                                    <th style="text-align:right">Remaining</th>
                                                    <th style="text-align:right; width:120px">Allocate</th>
                                                </tr>
                                            </thead>
                                            <tbody id="ar-invoice-body">
                                                <tr><td colspan="6" class="text-center text-muted">Select a link above</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="submit-btn" disabled>Save as Draft</button>
                        <a href="{{ route('party-offset.index') }}" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
 const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
(function () {
  var sel = document.getElementById('poSupplier'), btn = document.getElementById('poLinkBtn');
  if (!sel || !btn) return;
  // (2026-12-04) the box is for a pair not in the list: hidden once a linked supplier / customer is chosen
  var pair = document.getElementById('supplier_customer_id'), box = document.querySelector('.po-link');
  var sync = function () { if (box) box.style.display = pair && pair.value ? 'none' : ''; };
  if (pair) pair.addEventListener('change', sync);
  sync();
  sel.addEventListener('change', function () { btn.disabled = !sel.value; });
  btn.addEventListener('click', function () {
    if (sel.value) window.open(@json(url('supplier')) + '/' + sel.value + '/edit#customer-list', '_blank');
  });
})();
document.getElementById('supplier_customer_id').addEventListener('change', function () {
    var linkId = this.value;
    var apBody = document.getElementById('ap-invoice-body');
    var arBody = document.getElementById('ar-invoice-body');
    var pickers = document.getElementById('invoice-pickers');

    if (!linkId) {
        pickers.style.display = 'none';
        return;
    }

    fetch("{{ url('party-offset-invoices-for-link') }}/" + linkId)
        .then(function (r) { return r.json(); })
        .then(function (data) {
            pickers.style.display = 'block';
            apBody.innerHTML = buildRows(data.ap_invoices, 'ap_allocations', true);
            arBody.innerHTML = buildRows(data.ar_invoices, 'ar_allocations', false);
            attachRowListeners();
            recalculate();
        })
        .catch(function () {
            alert('Could not load invoices for this link.');
        });
});

// Reused verbatim from the app's existing date-formatting pattern (see
// new_blade.php) -- matches sys_date()'s server-side output (DD-Mon-YYYY)
// for a raw 'YYYY-MM-DD' string, so dates shown here match every other
// date on this screen instead of showing the raw ISO string from the
// AJAX JSON response.
const MONTH_ABBR = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
function formatDisplayDate(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const day = parts[2];
    const month = MONTH_ABBR[parseInt(parts[1], 10) - 1];
    const year = parts[0];
    return day + '-' + month + '-' + year;
}

// isAp: whether remaining = abs(amount) - abs(paid) (AP, negative amounts)
// or remaining = amount - paid (AR, positive amounts)
function escapeHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
}

function buildRows(invoices, fieldName, isAp) {
    if (!invoices || invoices.length === 0) {
        return '<tr><td colspan="6" class="text-center text-muted">No open invoices</td></tr>';
    }
    var rows = '';
    invoices.forEach(function (inv) {
        var remaining = isAp
            ? (Math.abs(parseFloat(inv.amount)) - Math.abs(parseFloat(inv.paid || 0)))
            : (parseFloat(inv.amount) - parseFloat(inv.paid || 0));
        remaining = Math.round(remaining * 100) / 100;
        if (remaining <= 0) return;

        var note = inv.narration || inv.other_reference || '';

        rows += '<tr>'
            + '<td><input type="checkbox" class="row-check" data-remaining="' + remaining + '" data-field="' + fieldName + '" data-id="' + inv.id + '"></td>'
            + '<td>' + escapeHtml(inv.invoice_no) + '</td>'
            + '<td>' + formatDisplayDate(inv.invoice_date) + '</td>'
            + '<td>' + escapeHtml(note) + '</td>'
            + '<td style="text-align:right">' + remaining.toFixed(currencyDecimals) + '</td>'
            + '<td><input type="number" step="0.01" min="0" max="' + remaining + '" class="form-control form-control-sm row-amount text-right" disabled></td>'
            + '</tr>';
    });
    return rows || '<tr><td colspan="6" class="text-center text-muted">No open invoices</td></tr>';
}

function attachRowListeners() {
    document.querySelectorAll('.row-check').forEach(function (cb) {
        cb.addEventListener('change', function () {
            var amountInput = this.closest('tr').querySelector('.row-amount');
            if (this.checked) {
                amountInput.disabled = false;
                amountInput.value = this.dataset.remaining;
                amountInput.name = this.dataset.field + '[' + this.dataset.id + ']';
            } else {
                amountInput.disabled = true;
                amountInput.removeAttribute('name');
                amountInput.value = '';
            }
            recalculate();
        });
    });
    document.querySelectorAll('.row-amount').forEach(function (input) {
        input.addEventListener('input', recalculate);
    });
}

function sumChecked(prefix) {
    var total = 0;
    document.querySelectorAll('#' + prefix + '-invoice-body .row-check:checked').forEach(function (cb) {
        var amountInput = cb.closest('tr').querySelector('.row-amount');
        total += parseFloat(amountInput.value || 0);
    });
    return Math.round(total * 100) / 100;
}

// (2026-12-08) how much is still to be allocated, and on which side
function showDifference(apTotal, arTotal) {
    var diff = Math.round((apTotal - arTotal) * 100) / 100;
    var box = document.getElementById('difference_display'), hint = document.getElementById('difference_hint');
    var abs = Math.abs(diff).toFixed(currencyDecimals);
    box.value = (diff < 0 ? '-' : '') + abs;
    box.style.color = diff === 0 ? (apTotal > 0 ? '#15803d' : '') : '#b91c1c';
    box.style.fontWeight = diff === 0 && apTotal === 0 ? '' : '600';
    hint.innerHTML = diff > 0 ? 'Select <b>' + abs + '</b> more on the receivable (customer) side, or reduce the payable side.'
        : diff < 0 ? 'Select <b>' + abs + '</b> more on the payable (supplier) side, or reduce the receivable side.'
        : (apTotal > 0 ? 'Both sides match.' : '');
    hint.style.color = diff === 0 ? '#15803d' : '#b91c1c';
}

function recalculate() {
    var apTotal = sumChecked('ap');
    var arTotal = sumChecked('ar');
    document.getElementById('ap-total-badge').innerText = apTotal.toFixed(currencyDecimals);
    document.getElementById('ar-total-badge').innerText = arTotal.toFixed(currencyDecimals);

    var matches = apTotal > 0 && apTotal === arTotal;
    document.getElementById('match-warning').style.display = (apTotal > 0 || arTotal > 0) && !matches ? 'block' : 'none';
    document.getElementById('amount_display').value = matches ? apTotal.toFixed(currencyDecimals) : (apTotal.toFixed(currencyDecimals) + ' / ' + arTotal.toFixed(currencyDecimals));
    showDifference(apTotal, arTotal);
    document.getElementById('amount').value = matches ? apTotal : 0;
    document.getElementById('submit-btn').disabled = !matches;
}
</script>
@endsection
