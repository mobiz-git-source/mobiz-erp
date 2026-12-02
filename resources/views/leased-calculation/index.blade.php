@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  /* confirm modal */
  #confirmModal .modal-content { border:0; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.4); }
  #confirmModal .modal-header { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; border:0; padding:14px 18px; }
  #confirmModal .modal-title { color:#fff; font-size:1rem; font-weight:700; }
  #confirmModal .btn-close { filter:invert(1); opacity:.8; }
  #confirmModal .modal-body { padding:16px 18px 6px; }
  #confirmModal label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
  #confirmModal .form-control { height:38px; border-radius:10px; border:1px solid #e3e7ef; font-size:.88rem; text-align:right; font-variant-numeric:tabular-nums; }
  #confirmModal .form-control[readonly] { background:#f6f7fb; }
  #confirmModal #grand_total { font-weight:700; color:#111827; }
  #confirmModal .modal-footer { border:0; padding:8px 18px 16px; }
  #confirmModal .modal-footer .btn { border-radius:10px; font-weight:600; font-size:.84rem; padding:8px 16px; }
  #confirmModal .modal-footer .btn-primary { background:#4f46e5; border-color:#4f46e5; }
</style>
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $drafts = $calculations->where('status', 1);
    $posted = $calculations->filter(fn ($c) => !in_array((int) $c->status, [0, 1]));
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Leased payroll calculations</h1>
          <p>Monthly charges for leased staff per supplier. Confirm a draft to add VAT and post it.</p>
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Calculations</span><b>{{ $calculations->count() }}</b><small>all suppliers</small></div>
        <div class="mz-kpi amber"><span>Drafts to confirm</span><b>{{ $drafts->count() }}</b><small>net {{ $m($drafts->sum('net_total')) }}</small></div>
        <div class="mz-kpi good"><span>Posted</span><b>{{ $m($posted->sum('grand_total')) }}</b><small>{{ $posted->count() }} {{ $posted->count() === 1 ? 'calculation' : 'calculations' }} incl. VAT</small></div>
        <div class="mz-kpi"><span>OT in posted</span><b>{{ $m($posted->sum('ot_amount')) }}</b><small>of normal {{ $m($posted->sum('normal_amount')) }}</small></div>
      </div>

      <div class="mz-card">
        <div class="mz-card-h">
          <h3>Calculations</h3>
          <input type="search" class="mz-search" id="lpSearch" placeholder="Search reference, supplier, month…">
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="value-table">
            <thead>
              <tr>
                <th>#</th><th>Reference</th><th>Supplier</th><th>Period</th>
                <th class="n">Normal</th><th class="n">OT</th><th class="n">Net total</th><th class="n">VAT</th><th class="n">Grand total</th>
                <th>Status</th><th>Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($calculations as $index => $calc)
                <tr>
                  <td class="no">{{ $index + 1 }}</td>
                  <td><b>{{ $calc->invoice_no }}</b></td>
                  <td>{{ $calc->supplier->name ?? '' }}</td>
                  <td>{{ $calc->month }} {{ $calc->year }}</td>
                  <td class="n">{{ $m($calc->normal_amount) }}</td>
                  <td class="n">{{ $m($calc->ot_amount) }}</td>
                  <td class="n">{{ $m($calc->net_total) }}</td>
                  <td class="n">{{ $calc->status == 1 ? '–' : $m($calc->vat) }}</td>
                  <td class="n"><b>{{ $calc->status == 1 ? '–' : $m($calc->grand_total) }}</b></td>
                  <td>
                    @if($calc->status == 0)<span class="pill cancel">Cancelled</span>
                    @elseif($calc->status == 1)<span class="pill draft">Draft</span>
                    @else<span class="pill posted">Posted</span>@endif
                  </td>
                  <td>
                    <span class="mz-act">
                      @if($calc->status == 1)
                        <button type="button" class="mz-btn pri" onclick="openConfirmModal({{ $calc->id }}, {{ (float) $calc->net_total }})">Confirm</button>
                      @endif
                      <a href="{{ route('leased-calculation.view', $calc->id) }}" class="mz-btn">View</a>
                      @if($calc->status == 1)
                        <form action="{{ route('leased-calculation.destroy', $calc->id) }}" method="POST" onsubmit="return confirm('Delete {{ $calc->invoice_no }}? This cannot be undone.');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="mz-btn del">Delete</button>
                        </form>
                      @endif
                    </span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="11" class="mz-empty">No leased payroll calculations yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Confirm Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="confirmForm" method="POST" style="width:100%">
      @csrf
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="confirmModalLabel">Confirm calculation</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="calc_id" name="calc_id">
          <div class="mb-3">
            <label for="amount" class="form-label">Net amount</label>
            <input type="text" id="amount" class="form-control" name="amount" readonly>
          </div>
          <div class="mb-3">
            <label for="vat" class="form-label">VAT (5%, can be changed)</label>
            <input type="number" step="{{ 1 / (10 ** $dec) }}" id="vat" class="form-control" name="vat">
          </div>
          <div class="mb-3">
            <label for="grand_total" class="form-label">Grand total</label>
            <input type="text" id="grand_total" class="form-control" name="grand_total" readonly>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="confirmSubmit">Confirm and post</button>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
   const currencyDecimals = {{ $dec }};
   const step = 1 / (10 ** currencyDecimals);

   function openConfirmModal(calcId, amountValue) {
       amountValue = parseFloat(amountValue) || 0;
       const vat = parseFloat((amountValue * 0.05).toFixed(currencyDecimals));
       const grandTotal = parseFloat((amountValue + vat).toFixed(currencyDecimals));

       document.getElementById('calc_id').value = calcId;
       document.getElementById('amount').value = amountValue.toFixed(currencyDecimals);
       document.getElementById('vat').value = vat.toFixed(currencyDecimals);
       document.getElementById('grand_total').value = grandTotal.toFixed(currencyDecimals);

       let route = `{{ route('leased-calculation.confirm', ['id' => 'PLACEHOLDER']) }}`;
       document.getElementById('confirmForm').action = route.replace('PLACEHOLDER', calcId);
       document.getElementById('confirmSubmit').disabled = false;

       new bootstrap.Modal(document.getElementById('confirmModal')).show();
   }

   document.addEventListener('DOMContentLoaded', function () {
       const vatInput = document.getElementById('vat');
       const amountInput = document.getElementById('amount');
       const grandTotalInput = document.getElementById('grand_total');
       vatInput.setAttribute('step', step);

       function recalculateGrandTotal() {
           const amount = parseFloat(amountInput.value) || 0;
           const vat = parseFloat(vatInput.value) || 0;
           grandTotalInput.value = (amount + vat).toFixed(currencyDecimals);
       }
       vatInput.addEventListener('input', recalculateGrandTotal);
       amountInput.addEventListener('input', recalculateGrandTotal);
       if (!vatInput.value) vatInput.value = (0).toFixed(currencyDecimals);

       // one click only: posting twice would post the calculation twice
       document.getElementById('confirmForm').addEventListener('submit', function () {
           const b = document.getElementById('confirmSubmit');
           setTimeout(function () { b.disabled = true; }, 0);
       });

       // quick filter
       const q = document.getElementById('lpSearch');
       q.addEventListener('input', function () {
           const t = q.value.trim().toLowerCase();
           document.querySelectorAll('#value-table tbody tr').forEach(function (tr) {
               tr.style.display = !t || tr.textContent.toLowerCase().indexOf(t) !== -1 ? '' : 'none';
           });
       });
   });
</script>
@endsection
