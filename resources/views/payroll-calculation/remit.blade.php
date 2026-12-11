@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $m = fn ($v) => number_format((float) $v, $dec);
  $empCount = collect($groupedEmployees)->sum(fn ($g) => count($g['employees']));
  $roundTotal = collect($groupedEmployees)->sum('round_off');
@endphp
<style>
  .rm-tbl td { vertical-align:middle; }
  .rm-tbl .fc { width:100%; height:32px; border:1px solid #e3e7ef; border-radius:8px; padding:0 8px; font-size:.82rem; background:#fff; text-align:right; }
  .rm-tbl input[type=date].fc { text-align:left; min-width:140px; }
  .rm-tbl .fc[readonly] { background:#f6f7fb; }
  .rm-tbl .fc.is-invalid { border-color:#d92d20; }
  .rm-tbl tfoot td { font-weight:700; background:#f6f7fb; border-top:2px solid var(--line); }
  .rm-det { font-size:.74rem; height:28px; padding:0 10px; border-radius:7px; border:1px solid var(--line); background:#fff; cursor:pointer; }
  #detailContent table { width:100%; font-size:.84rem; }
  #detailContent th { background:#f5f6fa; font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.04em; color:#4b5563; padding:6px 8px; }
  #detailContent td { padding:5px 8px; }
  #detailContent .form-control { height:30px; font-size:.82rem; text-align:right; }
  .rm-foot { display:flex; align-items:center; gap:10px; padding:12px 0; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Salary remit · {{ $calculation->invoice_no }}</h1>
          <p>{{ $calculation->type === 'Leave Approval' ? 'Leave settlement' : 'Payroll' }} {{ $calculation->month }} {{ $calculation->year }} — one remit per WPS entity and payment source; non-WPS employees are paid from their payment source and posted from the non-WPS payable. Use <b>Detail</b> to pay part of a WPS employee's salary in cash.</p>
        </div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('payroll-calculation.index')])</div>
      </div>

      @if(session('success'))<div class="mz-alert ok" style="margin-bottom:10px">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err" style="margin-bottom:10px">{{ session('error') }}</div>@endif
      @if ($errors->any())<div class="mz-alert err" style="margin-bottom:10px">{{ implode(' ', $errors->all()) }}</div>@endif
      @if(!empty($missingEntityEmployees))
        <div class="mz-alert info" style="margin-bottom:10px"><b>WPS entity missing (paid as cash):</b> {{ implode(', ', $missingEntityEmployees) }}</div>
      @endif
      @if(!empty($invalidPaymentEmployees))
        <div class="mz-alert err" style="margin-bottom:10px"><b>Payment source cannot be Cash for these WPS employees:</b> {{ implode(', ', $invalidPaymentEmployees) }}</div>
      @endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Payroll</span><b>{{ $calculation->invoice_no }}</b><small>{{ $calculation->month }} {{ $calculation->year }}</small></div>
        <div class="mz-kpi"><span>Groups</span><b>{{ count($groupedEmployees) }}</b><small>{{ $empCount }} employee(s)</small></div>
        <div class="mz-kpi good"><span>Net to remit</span><b>{{ $m(collect($groupedEmployees)->sum('total_amount')) }}</b>@if($roundTotal > 0)<small>incl. round off {{ $m($roundTotal) }}</small>@endif</div>
      </div>

      @if(empty($groupedEmployees))
        <div class="mz-card mz-empty" style="padding:30px;text-align:center">Nothing to remit — every employee on this payroll is already remitted or paid.</div>
      @else
      <form action="{{ route('payroll-calculation.remit-post') }}" method="POST" id="remitForm">
        @csrf
        <input type="hidden" name="id" value="{{ $calculation->id }}">
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-scroll">
            <table class="mz-tbl rm-tbl">
              <thead><tr>
                <th>Remit date</th><th>WPS entity</th><th>Payment source</th><th class="n">Employees</th>
                <th class="n">Net salary</th><th class="n">Cash</th><th class="n">WPS</th><th class="n">WPS charge</th><th></th>
              </tr></thead>
              <tbody>
              @foreach($groupedEmployees as $key => $group)
                <tr>
                  <td>
                    <input type="date" class="fc remit-date" name="groups[{{ $key }}][remit_date]" data-group="{{ $key }}" value="{{ date('Y-m-d') }}" required>
                    <div class="invalid-feedback" style="display:none;color:#d92d20;font-size:.7rem">Remit date is required</div>
                  </td>
                  <td><b>{{ $group['entity_name'] }}</b>@if(!$group['is_wps'])<div class="mz-sub" style="font-size:.7rem">Dr non-WPS payable</div>@endif
                    <input type="hidden" name="groups[{{ $key }}][entity_id]" value="{{ $group['entity_id'] }}">
                    <input type="hidden" name="groups[{{ $key }}][entity_name]" value="{{ $group['entity_name'] }}"></td>
                  <td>{{ $group['payment_source'] }}
                    <input type="hidden" name="groups[{{ $key }}][payment_source_id]" value="{{ $group['payment_source_id'] }}">
                    <input type="hidden" name="groups[{{ $key }}][payment_source]" value="{{ $group['payment_source'] }}"></td>
                  <td class="n">{{ count($group['employees']) }}</td>
                  <td class="n"><b>{{ $m(round($group['total_amount'], $dec)) }}</b>@if(($group['round_off'] ?? 0) > 0)<div class="mz-sub" style="font-size:.7rem">round off {{ $m($group['round_off']) }}</div>@endif
                    <input type="hidden" class="group-net" data-group="{{ $key }}" value="{{ $group['total_amount'] }}">
                    <input type="hidden" name="groups[{{ $key }}][total_amount]" value="{{ $group['total_amount'] }}"></td>
                  @if($group['is_wps'])
                  <td style="width:120px"><input type="number" class="fc group-cash" name="groups[{{ $key }}][cash_amount]" data-group="{{ $key }}" value="0" step="{{ pow(10, -$dec) }}" readonly></td>
                  <td style="width:130px"><input type="text" class="fc group-wps" name="groups[{{ $key }}][wps_amount]" data-group="{{ $key }}" value="{{ $group['total_amount'] }}" readonly></td>
                  <td style="width:120px"><input type="number" class="fc wps-charge" name="groups[{{ $key }}][wps_charge]" value="0" step="{{ pow(10, -$dec) }}"></td>
                  <td><button type="button" class="rm-det show-details" data-group="{{ $key }}"><i class="mdi mdi-account-cash"></i> Detail</button></td>
                  @else
                  <td class="n" style="width:120px">{{ $m($group['total_amount']) }}<input type="hidden" class="group-cash" data-group="{{ $key }}" value="{{ $group['total_amount'] }}"></td>
                  <td class="n" style="width:130px">—</td>
                  <td class="n" style="width:120px">—<input type="hidden" name="groups[{{ $key }}][wps_charge]" value="0"></td>
                  <td><button type="button" class="rm-det show-nonwps" data-group="{{ $key }}"><i class="mdi mdi-account-details"></i> Detail</button></td>
                  @endif
                </tr>
                <input type="hidden" name="groups[{{ $key }}][employee_ids]" value="{{ implode(',', array_column($group['employees'], 'id')) }}">
              @endforeach
              </tbody>
              <tfoot><tr>
                <td colspan="4">Total</td>
                <td class="n" id="totalNet">{{ $m(collect($groupedEmployees)->sum('total_amount')) }}</td>
                <td class="n" id="totalCash">{{ $m(0) }}</td>
                <td class="n" id="totalWps">{{ $m(0) }}</td>
                <td class="n" id="totalCharge">{{ $m(0) }}</td>
                <td></td>
              </tr></tfoot>
            </table>
          </div>
        </div>
        <div class="rm-foot">
          <button type="submit" class="mz-btn pri" id="submitBtn" style="height:38px;padding:0 20px"><i class="mdi mdi-bank-transfer"></i> Post remits</button>
          <a href="{{ route('payroll-calculation.index') }}" class="mz-btn" style="height:38px">Cancel</a>
          <span class="mz-sub">Posts Dr WPS payable (WPS) or Dr non-WPS payable (non-WPS) / Cr payment source per group, and the WPS charge.@if($roundTotal > 0) Amounts are rounded to the nearest 25 fils.@endif</span>
        </div>
      </form>
      @endif
    </div>
  </div>
</div>

<div class="modal fade" id="detailModal">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Employee split — cash / WPS</h5>
      <button type="button" class="btn-close close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body" id="detailContent"></div>
  </div></div>
</div>
@endsection

@section('script')
<script>
const groupedEmployees = @json($groupedEmployees);
const currencyDecimals = {{ $currencyDecimals ?? 2 }};
const step = Math.pow(10, -currencyDecimals);

/* ---------- MEMORY STORE ---------- */

let employeeCashStore = {};

/* ---------- DETAIL MODAL OPEN ---------- */

$('.show-details').click(function(){

    const group = $(this).data('group');
    const emps = groupedEmployees[group].employees;

    if (!employeeCashStore[group]) {
        employeeCashStore[group] = {};
    }

    let html = '<table class="table table-bordered">';
    html += '<tr><th>Employee</th><th>Net Salary</th><th>Cash</th><th>WPS</th></tr>';

    emps.forEach(emp => {

        const savedCash = employeeCashStore[group][emp.id] ?? 0;
        const wps = Math.round((emp.amount - savedCash) * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);

        html += `
<tr>
<td>${emp.name}</td>
<td>${(Math.round(emp.amount * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals)).toFixed(currencyDecimals)}</td>

<td>
<input type="number"
class="emp-cash form-control"
data-group="${group}"
data-emp="${emp.id}"
data-net="${emp.amount}"
value="${savedCash}"
step="${step}">
</td>

<td>
<input type="text"
class="emp-wps form-control"
value="${wps}"
readonly>
</td>
</tr>`;
    });

    html += '</table>';

    $('#detailModal .modal-title').text('Employee split — cash / WPS');
    $('#detailContent').html(html);
    $('#detailModal').modal('show');
});

/* ---------- NON-WPS DETAIL (read only) ---------- */

const fmt = v => (Math.round((parseFloat(v) || 0) * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals))
    .toLocaleString(undefined, {minimumFractionDigits: currencyDecimals, maximumFractionDigits: currencyDecimals});

$('.show-nonwps').click(function(){
    const g = groupedEmployees[$(this).data('group')];
    let html = '<table class="table table-bordered"><tr><th>Employee</th><th>Net salary</th><th>Round off</th><th>Already paid</th><th>To pay now</th></tr>';
    let t = {net:0, ro:0, pb:0, amt:0};
    g.employees.forEach(e => {
        t.net += +e.net || 0; t.ro += +e.round_off || 0; t.pb += +e.paid_before || 0; t.amt += +e.amount || 0;
        html += `<tr><td>${$('<div>').text(e.name).html()}</td><td style="text-align:right">${fmt(e.net)}</td>`
              + `<td style="text-align:right">${(+e.round_off) ? fmt(e.round_off) : ''}</td>`
              + `<td style="text-align:right">${(+e.paid_before) ? fmt(e.paid_before) : ''}</td>`
              + `<td style="text-align:right"><b>${fmt(e.amount)}</b></td></tr>`;
    });
    html += `<tr style="font-weight:700;background:#f6f7fb"><td>Total (${g.employees.length})</td><td style="text-align:right">${fmt(t.net)}</td>`
          + `<td style="text-align:right">${fmt(t.ro)}</td><td style="text-align:right">${fmt(t.pb)}</td><td style="text-align:right">${fmt(t.amt)}</td></tr></table>`
          + '<div style="font-size:.78rem;color:#6b7280">Already paid = paid earlier from Employee payments; only the rest is paid by this remit.</div>';
    $('#detailModal .modal-title').text('Non-WPS · ' + (g.payment_source || ''));
    $('#detailContent').html(html);
    $('#detailModal').modal('show');
});

/* ---------- EMPLOYEE CASH CHANGE ---------- */

$(document).on('input','.emp-cash', function(){

    const group = $(this).data('group');
    const emp = $(this).data('emp');
    const net = parseFloat($(this).data('net'));
    let cash = parseFloat($(this).val()) || 0;
    
    // Round to currency decimals
    cash = Math.round(cash * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);
    
    // Validate cash doesn't exceed net
    if (cash > net) {
        cash = net;
        $(this).val(cash.toFixed(currencyDecimals));
        alert('Cash amount cannot exceed net salary');
    }

    if (!employeeCashStore[group]) {
        employeeCashStore[group] = {};
    }

    // Store in memory
    employeeCashStore[group][emp] = cash;

    // Update WPS field
    const wps = Math.round((net - cash) * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);
    $(this).closest('tr').find('.emp-wps').val(wps.toFixed(currencyDecimals));

    // Remove any existing hidden inputs for this employee
    $(`input[name="groups[${group}][employees][${emp}][cash_amount]"]`).remove();
    
    // Create new hidden input with proper structure
    $('#remitForm').append(
        `<input type="hidden" 
                name="groups[${group}][employees][${emp}][cash_amount]" 
                value="${cash}">`
    );
    
    // Also add employee_id for better tracking
    $(`input[name="groups[${group}][employees][${emp}][employee_id]"]`).remove();
    $('#remitForm').append(
        `<input type="hidden" 
                name="groups[${group}][employees][${emp}][employee_id]" 
                value="${emp}">`
    );

    updateGroupTotals(group);
});

/* ---------- GROUP TOTAL UPDATE ---------- */

function updateGroupTotals(group) {
    let totalCash = 0;
    let totalWps = 0;
    let totalNet = 0;

    groupedEmployees[group].employees.forEach(emp => {
        const cash = employeeCashStore[group]?.[emp.id] || 0;
        const net = parseFloat(emp.amount) || 0;
        
        totalCash += cash;
        totalWps += (net - cash);
        totalNet += net;
    });

    // Round totals
    totalCash = Math.round(totalCash * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);
    totalWps = Math.round(totalWps * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);

    // Update group totals
    $(`.group-cash[data-group="${group}"]`).val(totalCash.toFixed(currencyDecimals));
    $(`.group-wps[data-group="${group}"]`).val(totalWps.toFixed(currencyDecimals));
    
    // Verify totals match
    console.log(`Group ${group} totals:`, {
        net: totalNet,
        cash: totalCash,
        wps: totalWps,
        sum: totalCash + totalWps
    });

    recalcFooterTotals();
}

// Add this to your script section
$('#remitForm').on('submit', function(e) {
    let isValid = true;
    
    // Validate all remit date fields
    $('.remit-date').each(function() {
        if (!$(this).val()) {
            $(this).addClass('is-invalid');
            $(this).siblings('.invalid-feedback').show();
            isValid = false;
        } else {
            $(this).removeClass('is-invalid');
            $(this).siblings('.invalid-feedback').hide();
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Please fill in all remit dates');
    }
});

/* ---------- FOOTER TOTALS ---------- */

function num(val) {
    if (!val) return 0;
    return parseFloat(val.toString().replace(/,/g,'')) || 0;
}

function recalcFooterTotals() {
    let tCash = 0, tWps = 0, tCharge = 0;

    $('.group-cash').each(function(){
        tCash += num($(this).val());
    });

    $('.group-wps').each(function(){
        tWps += num($(this).val());
    });

    $('.wps-charge').each(function(){
        tCharge += num($(this).val());
    });

    // Round totals
    tCash = Math.round(tCash * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);
    tWps = Math.round(tWps * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);
    tCharge = Math.round(tCharge * Math.pow(10, currencyDecimals)) / Math.pow(10, currencyDecimals);

    $('#totalCash').text(tCash.toFixed(currencyDecimals));
    $('#totalWps').text(tWps.toFixed(currencyDecimals));
    $('#totalCharge').text(tCharge.toFixed(currencyDecimals));
}

$('.wps-charge').on('input', recalcFooterTotals);

/* ---------- FORM SUBMIT ---------- */

$('#remitForm').submit(function(){
    $('#submitBtn').prop('disabled', true).text('Processing...');
});

recalcFooterTotals();

</script>
@endsection

