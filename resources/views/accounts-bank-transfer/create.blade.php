@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $dec = (int) ($currencyDecimals ?? 2); @endphp
<style>
  .mz-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:10px; }
  .mz-top h1 { margin:0; font-size:1.25rem; font-weight:700; color:var(--ink); }
  .mz-top p { margin:3px 0 0; font-size:.82rem; color:var(--muted); }
  .mz-top .mz-back { margin-left:auto; }
  .mz-form { padding:16px; }
  .mz-sec { font-size:.7rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin:0 0 8px; }
  .mz-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(200px, 1fr)); gap:12px 14px; align-items:start; }
  .mz-f { min-width:0; }
  .mz-f.wide { grid-column:span 2; }
  .mz-f.full { grid-column:1 / -1; }
  @media (max-width:560px) { .mz-f.wide { grid-column:auto; } }
  .mz-f > label { display:block; font-size:.68rem !important; font-weight:700 !important; letter-spacing:.06em; text-transform:uppercase !important; color:var(--muted) !important; margin:0 0 4px !important; }
  .mz-f > label .req { color:var(--bad); }
  .mz .form-control { height:38px !important; border-radius:10px !important; border:1px solid #e3e7ef !important; font-size:.86rem !important; color:var(--ink) !important; background-color:#fff !important; box-shadow:none !important; padding:0 12px !important; }
  .mz .form-control:focus { border-color:var(--accent) !important; box-shadow:var(--mz-focus-ring) !important; }
  .mz .form-control[readonly] { background:#f6f7fb !important; font-weight:700; }
  .mz input[type=number].form-control { text-align:right; font-variant-numeric:tabular-nums; }
  .mz-route { display:grid; grid-template-columns:minmax(0, 1fr) 40px minmax(0, 1fr); gap:10px; align-items:end; }
  .mz-route .arrow { height:38px; display:flex; align-items:center; justify-content:center; color:var(--accent); font-size:1.3rem; }
  @media (max-width:640px) { .mz-route { grid-template-columns:1fr; } .mz-route .arrow { height:auto; transform:rotate(90deg); } }
  .mz-divider { height:1px; background:var(--line); margin:16px 0; border:0; }
  .mz-summary { margin-top:16px; padding:12px 14px; border-radius:12px; background:var(--soft); border:1px dashed #dfe3ec; font-size:.86rem; color:#334155; }
  .mz-summary b { color:var(--ink); }
  .mz-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; }
  .mz-sbtn { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:10px; font-size:.86rem; font-weight:600; border:1px solid #e3e7ef; background:#fff; color:#334155 !important; cursor:pointer; }
  .mz-sbtn.pri { background:linear-gradient(135deg, #4f46e5, #6d5dfc); border-color:transparent; color:#fff !important; box-shadow:0 6px 14px -8px rgba(79,70,229,.8); }
  .mz-sbtn[disabled] { opacity:.6; cursor:wait; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-card" style="padding:14px 16px;margin-bottom:10px">
        <div class="mz-top" style="margin:0">
          <div>
            <h1>New bank transfer</h1>
            <p>Move money between your own bank and cash accounts.</p>
          </div>
          <div class="mz-back">@include('partials.back-link', ['url' => url('accounts-bank-transfer')])</div>
        </div>
      </div>

      @if ($errors->any())
        <div class="mz-alert err"><b>Please check the form:</b><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif
      @if (session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if (session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif

      <form action="{{ route('accounts-bank-transfer.store') }}" method="POST" id="accountspayment" class="mz-card mz-form">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

        <div class="mz-sec">Accounts</div>
        <div class="mz-route">
          <div class="mz-f">
            <label for="bank_id_from">From <span class="req">*</span></label>
            <select class="form-control" name="bank_id_from" id="bank_id_from" required>
              <option value="">Select account</option>
              @foreach ($banksFrom as $bank)
                <option value="{{ $bank->id }}" data-type="{{ strtoupper((string) $bank->type) }}" {{ (string) old('bank_id_from') === (string) $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }}</option>
              @endforeach
            </select>
          </div>
          <div class="arrow"><i class="mdi mdi-arrow-right-bold"></i></div>
          <div class="mz-f">
            <label for="bank_id_to">To <span class="req">*</span></label>
            <select class="form-control" name="bank_id_to" id="bank_id_to" required>
              <option value="">Select account</option>
              @foreach ($banksTo as $bank)
                <option value="{{ $bank->id }}" data-type="{{ strtoupper((string) $bank->type) }}" {{ (string) old('bank_id_to') === (string) $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <hr class="mz-divider">
        <div class="mz-sec">Payment</div>
        <div class="mz-grid">
          <div class="mz-f">
            <label for="payment_date">Date <span class="req">*</span></label>
            <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required>
          </div>
          <div class="mz-f">
            <label for="payment_type">Payment type <span class="req">*</span></label>
            <select class="form-control" name="payment_type" id="payment_type" required data-old="{{ old('payment_type') }}">
              <option value="">Choose From first</option>
            </select>
          </div>
          <div class="mz-f pt-cheque" style="display:none">
            <label for="cheque_no">Cheque no <span class="req">*</span></label>
            <input type="text" class="form-control" id="cheque_no" name="cheque_no" value="{{ old('cheque_no') }}" maxlength="50">
          </div>
          <div class="mz-f pt-cheque" style="display:none">
            <label for="cheque_date">Cheque date <span class="req">*</span></label>
            <input type="date" class="form-control" id="cheque_date" name="cheque_date" value="{{ old('cheque_date') }}">
          </div>
          <div class="mz-f pt-transfer" style="display:none">
            <label for="transfer_id">Transfer reference</label>
            <input type="text" class="form-control" id="transfer_id" name="transfer_id" value="{{ old('transfer_id') }}" maxlength="100">
          </div>
        </div>

        <hr class="mz-divider">
        <div class="mz-sec">Amount</div>
        <div class="mz-grid">
          <div class="mz-f">
            <label for="currency_id">Currency</label>
            <select class="form-control" name="currency_id" id="currency_id">
              @foreach ($currency as $cur)
                @php $isDef = in_array((string) $cur->is_default, ['1', 'Yes'], true); @endphp
                <option value="{{ $cur->id }}" {{ old('currency_id') !== null ? ((string) old('currency_id') === (string) $cur->id ? 'selected' : '') : ($isDef ? 'selected' : '') }}>{{ $cur->currency }}</option>
              @endforeach
            </select>
          </div>
          <div class="mz-f">
            <label for="main_exchange_rate">Exchange rate</label>
            <input type="number" class="form-control" name="main_exchange_rate" id="main_exchange_rate" step="any" min="0" value="{{ old('main_exchange_rate', 1) }}">
          </div>
          <div class="mz-f">
            <label for="main_doc_amount">Amount <span class="req">*</span></label>
            <input type="number" class="form-control" name="main_doc_amount" id="main_doc_amount" step="{{ 1 / (10 ** $dec) }}" min="0" value="{{ old('main_doc_amount') }}" required>
          </div>
          <div class="mz-f">
            <label for="main_local_amount">Local amount</label>
            <input type="number" class="form-control" name="main_local_amount" id="main_local_amount" step="any" readonly>
          </div>
          <div class="mz-f full">
            <label for="narration">Narration</label>
            <input type="text" class="form-control" id="narration" name="narration" value="{{ old('narration') }}" maxlength="500" placeholder="What is this transfer for?">
          </div>
        </div>

        <div class="mz-summary" id="mz-summary" style="display:none"></div>

        <div class="mz-actions">
          <a href="{{ url('accounts-bank-transfer') }}" class="mz-sbtn">Cancel</a>
          <button type="submit" class="mz-sbtn pri" id="submit_button"><i class="mdi mdi-check"></i> Save transfer</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
    var DEC = {{ $dec }};
    var $from = $('#bank_id_from'), $to = $('#bank_id_to'), $type = $('#payment_type');

    function fmt(n) { return (Number(n) || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); }

    // payment types depend on the From account: Cash always, Cheque / Transfer only from a bank
    function fillTypes() {
        var t = $from.find('option:selected').data('type');
        var keep = $type.val() || $type.data('old');
        $type.empty();
        if (!$from.val()) { $type.append('<option value="">Choose From first</option>'); toggleFields(); return; }
        $type.append('<option value="">Select type</option><option value="Cash">Cash</option>');
        if (t === 'BANK') $type.append('<option value="Cheque">Cheque</option><option value="Transfer">Transfer</option>');
        if (keep && $type.find('option[value="' + keep + '"]').length) $type.val(keep);
        $type.data('old', '');
        toggleFields();
    }

    // the same account cannot be on both sides
    function blockSame() {
        var f = $from.val();
        $to.find('option').prop('disabled', false);
        if (f) $to.find('option[value="' + f + '"]').prop('disabled', true);
        if ($to.val() && $to.val() === f) $to.val('');
        summary();
    }

    function toggleFields() {
        var v = $type.val();
        $('.pt-cheque').toggle(v === 'Cheque').find('input').prop('required', v === 'Cheque');
        $('.pt-transfer').toggle(v === 'Transfer');
        summary();
    }

    function calculateLocalAmount() {
        var rate = parseFloat($('#main_exchange_rate').val()) || 0;
        var doc = parseFloat($('#main_doc_amount').val()) || 0;
        $('#main_local_amount').val((rate * doc).toFixed(DEC));
        summary();
    }

    function summary() {
        var amt = parseFloat($('#main_local_amount').val()) || 0;
        if (!$from.val() || !$to.val() || !amt) { $('#mz-summary').hide(); return; }
        $('#mz-summary').html('Moving <b>' + fmt(amt) + '</b> from <b>' + $('<i>').text($from.find('option:selected').text()).html() + '</b> to <b>'
            + $('<i>').text($to.find('option:selected').text()).html() + '</b>' + ($type.val() ? ' by <b>' + $type.val().toLowerCase() + '</b>' : '') + '.').show();
    }

    $from.on('change', function () { fillTypes(); blockSame(); });
    $to.on('change', summary);
    $type.on('change', toggleFields);
    $('#main_exchange_rate, #main_doc_amount').on('input', calculateLocalAmount);

    $('#currency_id').on('change', function () {
        var id = $(this).val();
        if (!id) { $('#main_exchange_rate').val(1); calculateLocalAmount(); return; }
        $.get("{{ url('/') }}/currency/selling-rate/" + id)
            .done(function (r) { $('#main_exchange_rate').val(r && r.selling_rate ? r.selling_rate : 1); })
            .fail(function () { $('#main_exchange_rate').val(1); })
            .always(calculateLocalAmount);
    });

    // one click only
    document.getElementById('accountspayment').addEventListener('submit', function () {
        var b = document.getElementById('submit_button');
        setTimeout(function () { b.disabled = true; b.innerHTML = 'Saving…'; }, 0);
    });

    fillTypes(); blockSame(); calculateLocalAmount();
})();
</script>
@endsection
