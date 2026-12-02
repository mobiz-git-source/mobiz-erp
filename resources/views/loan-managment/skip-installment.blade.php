@extends('layouts.layout')
@section('content')
{{-- Skip / reschedule an installment (2026-11-02): added "move this and later installments", and nothing is
     placed in a payroll period that is already past or in process ($nextMonth). --}}
@php
    $dec  = $currencyDecimals ?? 2;
    $next = $nextMonth ?? \Carbon\Carbon::today()->startOfMonth();
    $shiftEmis = $shiftEmis ?? collect();
@endphp
<style>
  .main-panel.sk-page { flex:1 1 auto; width:auto !important; min-width:0; }
  .sk-page > .content-wrapper { padding:10px !important; }
  .sk { --ink:#0f172a; --muted:var(--mz-muted); --line:#e3e7ef; --soft:#f6f7fb; --accent:var(--mz-accent);
        background:#fff; border:1px solid #eceef4; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px -18px rgba(15,23,42,.25); }
  .sk-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; padding:16px 20px;
             background:linear-gradient(135deg,#4f46e5 0%,#6d5dfc 55%,#8b7cff 100%); color:#fff; }
  .sk-head h4 { margin:0 !important; font-size:1.15rem !important; font-weight:700 !important; color:#fff !important; }
  .sk-head p { margin:3px 0 0 !important; font-size:.82rem; color:#fff !important; opacity:.9; }
  .sk-back { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 14px; border-radius:10px; font-size:.82rem; font-weight:600;
             background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.35); color:#fff !important; text-decoration:none !important; }
  .sk-body { padding:18px 20px; }
  .sk-info { display:inline-flex; align-items:center; gap:7px; font-size:.8rem; color:#1a4a8a; background:#eef5ff; border:1px solid #d6e6fb;
             border-radius:9px; padding:7px 11px; margin-bottom:14px; }
  .sk-alert { border-radius:10px; padding:10px 14px; font-size:.84rem; margin-bottom:14px; background:#fdeeee; border:1px solid #f6d0d0; color:#a32d2d; }
  .sk-q { font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin:0 0 8px; }
  .sk-opt { display:flex; gap:12px; align-items:flex-start; border:1px solid var(--line); border-radius:12px; padding:12px 14px; margin-bottom:10px; cursor:pointer; }
  .sk-opt:hover { border-color:#c9cdf8; }
  .sk-opt.on { border-color:var(--accent); background:#f7f7ff; box-shadow:0 0 0 3px rgba(79,70,229,.08); }
  .sk-opt.off { opacity:.55; cursor:not-allowed; }
  .sk-opt input[type=radio] { margin-top:3px; accent-color:var(--accent); width:16px; height:16px; flex:0 0 auto; }
  .sk-opt b { display:block; font-size:.9rem; color:var(--ink); }
  .sk-opt span { display:block; font-size:.78rem; color:var(--muted); margin-top:2px; }
  .sk-extra { margin:10px 0 2px; display:none; }
  .sk-opt.on .sk-extra { display:block; }
  .sk .form-control { height:40px !important; border-radius:10px !important; border:1px solid var(--line) !important; font-size:.86rem !important; color:var(--ink) !important; box-shadow:none !important; }
  .sk textarea.form-control { height:auto !important; min-height:70px; padding:10px 12px !important; }
  .sk-month { width:220px !important; max-width:100%; }
  .sk-prev { width:100%; border-collapse:collapse; font-size:.8rem; margin-top:10px; }
  .sk-prev th { text-align:left; font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:6px 8px; background:var(--soft); }
  .sk-prev td { padding:6px 8px; border-bottom:1px solid #f0f2f6; font-variant-numeric:tabular-nums; }
  .sk-prev td.to { font-weight:700; color:var(--accent); }
  .sk-prev .num { text-align:right; }
  .sk-foot { display:flex; justify-content:flex-end; gap:8px; padding:14px 20px; border-top:1px solid #eef0f5; background:var(--soft); }
  .sk-btn { display:inline-flex; align-items:center; gap:7px; height:40px; padding:0 18px; border-radius:10px; font-size:.86rem; font-weight:600;
            border:1px solid var(--line); background:#fff; color:#334155 !important; text-decoration:none !important; cursor:pointer; }
  .sk-btn.primary { background:linear-gradient(135deg,#4f46e5,#6d5dfc); border-color:transparent; color:#fff !important; }
  .sk-btn[disabled] { opacity:.65; cursor:wait; }
</style>

<div class="main-panel sk-page">
  <div class="content-wrapper">
    <form class="sk" id="sk-form" method="POST" action="{{ route('loan.skip-installment.store', $emi->id) }}">
      @csrf
      <div class="sk-head">
        <div>
          <h4>Skip / reschedule installment #{{ $emi->emi_no }} &middot; {{ $loan->invoice_no }}</h4>
          <p>Due {{ \Carbon\Carbon::parse($emi->due_date)->format('d M Y') }} &middot; Amount {{ number_format($emi->total_emi, $dec) }}</p>
        </div>
        <a href="{{ route('loan.installments', $loan->id) }}" class="sk-back">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
          Back to installments
        </a>
      </div>

      <div class="sk-body">
        @if(session('error'))<div class="sk-alert">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="sk-alert">{{ $errors->first() }}</div>@endif

        <div class="sk-info">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
          Next payroll month: <b>{{ $next->format('M Y') }}</b> &mdash; earlier periods are already processed or in process, so nothing is moved before it.
        </div>

        <p class="sk-q">What should happen?</p>

        {{-- 1. shift --}}
        <label class="sk-opt" data-mode="shift">
          <input type="radio" name="mode" value="shift" {{ old('mode', 'shift') === 'shift' ? 'checked' : '' }}>
          <div style="flex:1;min-width:0">
            <b>Move this and all later installments, one per month</b>
            <span>For an employee back from a long leave: installments {{ $shiftEmis->pluck('emi_no')->map(fn($n) => '#'.$n)->implode(', ') }} start again from the month you pick. Amounts do not change.</span>
            <div class="sk-extra">
              <label class="sk-q" for="start_month" style="margin-top:4px">Start from</label>
              <input type="month" class="form-control sk-month" id="start_month" name="start_month"
                     value="{{ old('start_month', $next->format('Y-m')) }}" min="{{ $next->format('Y-m') }}">
              <table class="sk-prev">
                <thead><tr><th>EMI</th><th>Now due</th><th>New due</th><th class="num">Amount</th></tr></thead>
                <tbody id="sk-prev-body">
                  @foreach($shiftEmis as $s)
                    <tr data-i="{{ $loop->index }}"><td>#{{ $s->emi_no }}</td><td>{{ \Carbon\Carbon::parse($s->due_date)->format('d M Y') }}</td>
                        <td class="to"></td><td class="num">{{ number_format($s->total_emi, $dec) }}</td></tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </label>

        {{-- 2. append --}}
        <label class="sk-opt" data-mode="append">
          <input type="radio" name="mode" value="append" {{ old('mode') === 'append' ? 'checked' : '' }}>
          <div>
            <b>Add as a new installment at the end of the schedule</b>
            <span>Only this installment moves; the loan term extends by one period. Never placed before {{ $next->format('M Y') }}.</span>
          </div>
        </label>

        {{-- 3. merge --}}
        <label class="sk-opt {{ $mergeOptions->isEmpty() ? 'off' : '' }}" data-mode="merge">
          <input type="radio" name="mode" value="merge" {{ $mergeOptions->isEmpty() ? 'disabled' : '' }} {{ old('mode') === 'merge' ? 'checked' : '' }}>
          <div style="flex:1;min-width:0">
            <b>Add this amount on top of a future installment</b>
            <span>{{ $mergeOptions->isEmpty() ? 'Not available: no open installment of this loan falls in ' . $next->format('M Y') . ' or later.' : 'Pick an installment from ' . $next->format('M Y') . ' onwards.' }}</span>
            @if($mergeOptions->isNotEmpty())
            <div class="sk-extra">
              <select name="target_emi_id" class="form-control">
                @foreach($mergeOptions as $option)
                  <option value="{{ $option->id }}">
                    EMI #{{ $option->emi_no }} - {{ \Carbon\Carbon::parse($option->due_date)->format('d M Y') }}
                    (currently {{ number_format($option->total_emi, $dec) }}, would become {{ number_format($option->total_emi + $emi->total_emi, $dec) }})
                  </option>
                @endforeach
              </select>
            </div>
            @endif
          </div>
        </label>

        <p class="sk-q" style="margin-top:14px">Reason / remarks</p>
        <textarea name="remarks" class="form-control" placeholder="e.g. Back from long leave - deductions restart from next payroll">{{ old('remarks') }}</textarea>
      </div>

      <div class="sk-foot">
        <a href="{{ route('loan.installments', $loan->id) }}" class="sk-btn">Cancel</a>
        <button type="submit" class="sk-btn primary" id="sk-save">Confirm</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var opts = document.querySelectorAll('.sk-opt'), month = document.getElementById('start_month');
  var MON = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  function sync() {
    opts.forEach(function (o) { var r = o.querySelector('input[type=radio]'); o.classList.toggle('on', r.checked); });
  }
  function preview() {
    if (!month || !month.value) { return; }
    var p = month.value.split('-'), y = +p[0], m = +p[1] - 1;
    document.querySelectorAll('#sk-prev-body tr').forEach(function (tr) {
      var i = +tr.getAttribute('data-i'), mm = m + i, yy = y + Math.floor(mm / 12);
      tr.querySelector('.to').textContent = '01 ' + MON[((mm % 12) + 12) % 12] + ' ' + yy;
    });
  }
  opts.forEach(function (o) { o.querySelector('input[type=radio]').addEventListener('change', sync); });
  if (month) { month.addEventListener('input', preview); month.addEventListener('change', preview); }
  sync(); preview();

  document.getElementById('sk-form').addEventListener('submit', function (e) {
    var mode = (document.querySelector('input[name=mode]:checked') || {}).value;
    var msg = mode === 'shift'
      ? 'Move installments {{ $shiftEmis->pluck('emi_no')->map(fn($n) => '#'.$n)->implode(', ') }} to start from ' + (month ? month.value : '') + ', one per month?'
      : 'This will reschedule installment #{{ $emi->emi_no }} and cancel its pending payroll deduction. Continue?';
    if (!confirm(msg)) { e.preventDefault(); return; }
    var b = document.getElementById('sk-save'); setTimeout(function () { b.disabled = true; }, 0);
  });
});
</script>
@endsection
