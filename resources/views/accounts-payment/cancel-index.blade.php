@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
@php $dec = (int) ($currencyDecimals ?? 2); $rows = collect($payments); @endphp
<style>
  .ci-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ci-q { position:relative; flex:1 1 280px; max-width:420px; }
  .ci-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); }
  .ci-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .ci-q input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ci-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .ci-tbl tr.cx td { color:#9aa1ad; }
  .ci-del { color:var(--bad) !important; border-color:#f3d3d3 !important; } .ci-del:hover { background:var(--bad-soft); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div><h1>Cancel a payment</h1><p>Cancelling reverses the payment's GL and frees the bills it paid</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => url('accounts-payment')])</div>
      </div>

      @if ($errors->any())<div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
      @if (session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if (session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="ci-bar">
          <div class="ci-q"><i class="mdi mdi-magnify"></i><input type="text" id="ciQ" placeholder="Search voucher, party, date or amount…" autocomplete="off"></div>
          <span class="ci-cnt"><b id="ciShown">{{ $rows->count() }}</b> of {{ $rows->count() }}</span>
        </div>
        <div class="mz-scroll" style="max-height:70vh">
          <table class="mz-tbl ci-tbl" id="value-table">
            <thead><tr><th>Date</th><th>Voucher</th><th>Paid to</th><th>Mode</th><th class="n">Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse($rows as $payment)
                @php
                    $payee = $payment->resolvePayee();
                    $party = $payment->account_type == 'Bank' ? ($payee->bank_name ?? 'N/A') : ($payee->name ?? 'N/A');
                    $amt = number_format((float) $payment->local_amount, $dec);
                    $text = strtolower($payment->voucher_no . ' ' . $party . ' ' . $payment->payment_type . ' ' . sys_date($payment->in_date) . ' ' . $amt . ' ' . str_replace(',', '', $amt));
                @endphp
                <tr class="{{ $payment->status == 0 ? 'cx' : '' }}" data-text="{{ $text }}">
                  <td>{{ sys_date($payment->in_date) }}</td>
                  <td><b>{{ $payment->voucher_no }}</b></td>
                  <td class="wrap">{{ $party }}</td>
                  <td>{{ ucfirst($payment->payment_type) }}</td>
                  <td class="n"><b>{{ $amt }}</b></td>
                  <td>@if($payment->status == 0)<span class="ap-pill bad">Cancelled</span>@else<span class="ap-pill ok">Confirmed</span>@endif</td>
                  <td style="text-align:right">
                    @if($payment->status != 0)
                      <button type="button" class="mz-btn ci-del cancel-btn"
                        data-id="{{ $payment->id }}" data-no="{{ $payment->voucher_no }}"
                        data-date="{{ !empty($payment->in_date) ? \Carbon\Carbon::parse(trim($payment->in_date))->format('Y-m-d') : '' }}">
                        <i class="mdi mdi-close-circle-outline"></i> Cancel
                      </button>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">No payments.</td></tr>
              @endforelse
              <tr id="ciNone" style="display:none"><td colspan="7" class="mz-empty">No payment matches.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade ap-md" id="cancelModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="cancelForm" method="POST">
      @csrf
      <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Cancel payment <span id="cancelNo"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <input type="hidden" name="invoice_id" id="cancelInvoiceId">
          <input type="hidden" name="idempotency_token" id="cancel_idempotency_token" value="">
          <div class="mb-2"><label>Cancel date (the payment's date)</label><input type="date" name="in_date" id="cancel_in_date" class="form-control" required readonly></div>
          <div class="mb-1"><label for="cancel_reason">Reason</label><textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="3" required></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-danger">Confirm cancel</button></div>
      </div>
    </form>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
  var baseUrl = {!! json_encode(url('/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var rows = Array.prototype.slice.call(document.querySelectorAll('#value-table tbody tr[data-text]'));
  document.getElementById('ciQ').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase().replace(/,/g, ''), n = 0;
    rows.forEach(function (r) { var ok = !q || r.dataset.text.replace(/,/g, '').indexOf(q) !== -1; r.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('ciShown').textContent = n;
    document.getElementById('ciNone').style.display = rows.length && !n ? '' : 'none';
  });
  var uuid = function () { return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16); }); };
  $(document).on('click', '.cancel-btn', function (e) {
    e.preventDefault();
    var $b = $(this), id = $b.data('id'), html = $b.html();
    $b.prop('disabled', true).html('Checking…');
    $.get(baseUrl + '/check-payment-cancellable/' + id).done(function (res) {
      if (res.cancellable) {
        $('#cancelInvoiceId').val(id); $('#cancel_idempotency_token').val(uuid());
        $('#cancelForm').attr('action', baseUrl + '/payment-cancel/' + id);
        $('#cancel_in_date').val($b.data('date') || ''); $('#cancelNo').text($b.data('no'));
        $('#cancelModal').modal('show');
      } else {
        Swal.fire({ icon: 'error', title: 'Cannot cancel', text: res.message, confirmButtonColor: '#4f46e5' });
      }
    }).fail(function () {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Could not check whether the payment can be cancelled. Please try again.' });
    }).always(function () { $b.prop('disabled', false).html(html); });
  });
  $('#cancelForm').on('submit', function () { $(this).find('button[type=submit]').prop('disabled', true).text('Cancelling…'); });
  $('#cancelModal').on('hidden.bs.modal', function () { $('#cancel_reason').val(''); $('#cancel_in_date').val(''); $('#cancelForm').attr('action', ''); });
})();
</script>
@endsection
