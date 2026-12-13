@extends('layouts.layout')
@section('content')
@include('vat-returns._style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $d = fn ($v) => $v ? (function_exists('sys_date') ? sys_date($v) : \Carbon\Carbon::parse($v)->format('d-M-Y')) : '';
@endphp
<div class="main-panel vr-panel">
  <div class="content-wrapper">
    <div class="vr">
      <div class="vr-hero">
        <div class="row1">
          <div>
            <h1>VAT returns</h1>
            <p>One return per period: check the figures, file it, then record the payment to the tax authority (or the refund).</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="vr-hb" href="{{ url('vat/summary') }}">VAT summary report</a>
          </div>
        </div>
        @if(empty($notReady))
        <div class="chips">
          @if($settings->trn)<span class="chip">TRN {{ $settings->trn }}</span>@endif
          <span class="chip">{{ ucfirst($settings->frequency) }} filing</span>
          @if($books['output'] !== null)<span class="chip">Output VAT in books {{ $m(-$books['output']) }}</span>@endif
          @if($books['input'] !== null)<span class="chip">Input VAT in books {{ $m($books['input']) }}</span>@endif
          @if($books['payable'] !== null)<span class="chip">VAT payable in books {{ $m(-$books['payable']) }}</span>@endif
        </div>
        @endif
      </div>

      @if(session('error'))<div class="vr-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="vr-alert ok">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="vr-alert err">{{ $errors->first() }}</div>@endif

      @if(!empty($notReady))
        <div class="vr-card"><b>The VAT return tables are not set up yet.</b><div class="vr-muted" style="margin-top:4px">Run <code>vat_module_setup.sql</code> once on the database, then reload this page.</div></div>
      @else
      <div class="vr-grid">
        <div class="vr-card c4">
          <h3><span>New return</span><small>next period suggested</small></h3>
          <form method="POST" action="{{ route('vat-returns.store') }}" class="vr-once">
            @csrf
            <div class="vr-fg">
              <div class="vr-f"><label>From</label><input type="date" class="fc" name="period_from" value="{{ old('period_from', $suggest['from']) }}" required></div>
              <div class="vr-f"><label>To</label><input type="date" class="fc" name="period_to" value="{{ old('period_to', $suggest['to']) }}" required></div>
            </div>
            <p class="vr-muted" style="margin:8px 0 10px">Figures come from confirmed sales, sales returns, purchases and purchase returns of the period. You can check and adjust them before filing.</p>
            <button class="vr-btn pri" type="submit">Create draft return</button>
          </form>
        </div>

        <div class="vr-card c8">
          <h3><span>Returns</span><small>{{ $returns->count() }} {{ $returns->count() === 1 ? 'return' : 'returns' }} &middot; click a row to open</small></h3>
          <div style="overflow-x:auto">
          <table class="vr-tbl">
            <thead><tr><th>Return</th><th>Period</th><th>Due</th><th class="n">Output VAT</th><th class="n">Input VAT</th><th class="n">Net</th><th class="n">Settled</th><th class="n">Open</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($returns as $r)
                @php $open = abs((float) $r->net_vat) - (float) $r->settled; $late = $r->status !== 'Draft' && in_array($r->status, ['Filed', 'Part paid']) && $r->due_date && $r->due_date < date('Y-m-d'); @endphp
                <tr class="click" onclick="location.href='{{ route('vat-returns.show', $r->id) }}'">
                  <td><b>{{ $r->return_no }}</b></td>
                  <td>{{ $d($r->period_from) }} – {{ $d($r->period_to) }}</td>
                  <td style="{{ $late ? 'color:var(--bad);font-weight:700' : '' }}">{{ $d($r->due_date) }}</td>
                  <td class="n">{{ $m($r->output_vat) }}</td>
                  <td class="n">{{ $m($r->input_vat) }}</td>
                  <td class="n"><b>{{ $m($r->net_vat) }}</b>@if($r->net_vat < 0)<div class="vr-muted">refund</div>@endif</td>
                  <td class="n">{{ $m($r->settled) }}</td>
                  <td class="n">{{ $r->status === 'Draft' ? '–' : $m($open) }}</td>
                  <td><span class="pill p-{{ \Illuminate\Support\Str::before($r->status, ' ') }}">{{ $r->status }}</span></td>
                </tr>
              @empty
                <tr><td colspan="9" class="vr-muted" style="text-align:center;padding:24px">No returns yet. Create the first one on the left.</td></tr>
              @endforelse
            </tbody>
          </table>
          </div>
        </div>

        <details class="vr-card c12" {{ $settings->id ? '' : 'open' }}>
          <summary>VAT settings {!! $settings->id ? '' : '<span class="pill p-Part" style="margin-left:6px">not saved yet</span>' !!}</summary>
          <form method="POST" action="{{ route('vat-returns.settings') }}" style="margin-top:12px">
            @csrf
            @php
              $sel = function ($name, $value, $required = true) use ($accounts) {
                  $h = '<select class="fc" name="' . $name . '"' . ($required ? ' required' : '') . '><option value="">' . ($required ? 'Choose account' : 'None') . '</option>';
                  foreach ($accounts as $a) { $h .= '<option value="' . $a->id . '"' . ((string) old($name, $value) === (string) $a->id ? ' selected' : '') . '>' . e($a->name) . ' (' . e($a->account_type) . ')</option>'; }
                  return $h . '</select>';
              };
            @endphp
            <div class="vr-fg">
              <div class="vr-f"><label>TRN</label><input class="fc" name="trn" value="{{ old('trn', $settings->trn) }}" maxlength="30"></div>
              <div class="vr-f"><label>Filing frequency</label>
                <select class="fc" name="frequency"><option value="quarterly" {{ old('frequency', $settings->frequency) === 'quarterly' ? 'selected' : '' }}>Quarterly</option><option value="monthly" {{ old('frequency', $settings->frequency) === 'monthly' ? 'selected' : '' }}>Monthly</option></select></div>
              <div class="vr-f"><label>A period starts on</label><input type="date" class="fc" name="first_period_start" value="{{ old('first_period_start', $settings->first_period_start) }}"></div>
            </div>
            <div class="vr-fg" style="margin-top:10px">
              <div class="vr-f"><label>Output VAT account</label>{!! $sel('output_account_id', $settings->output_account_id) !!}</div>
              <div class="vr-f"><label>Input VAT account</label>{!! $sel('input_account_id', $settings->input_account_id) !!}</div>
              <div class="vr-f"><label>VAT payable (owed to authority)</label>{!! $sel('payable_account_id', $settings->payable_account_id) !!}</div>
              <div class="vr-f"><label>VAT refund receivable</label>{!! $sel('refund_account_id', $settings->refund_account_id) !!}</div>
              <div class="vr-f"><label>Penalty expense</label>{!! $sel('penalty_account_id', $settings->penalty_account_id, false) !!}</div>
              <div class="vr-f"><label>Card service charge expense</label>{!! $sel('service_charge_account_id', $settings->service_charge_account_id ?? null, false) !!}</div>
            </div>
            <p class="vr-muted" style="margin:10px 0">Filing posts Dr Output VAT, Cr Input VAT for the period, and the difference to <b>VAT payable</b> (or <b>refund receivable</b>). Choosing the Output VAT account as "VAT payable" keeps today's practice of paying VAT against Output VAT.</p>
            <button class="vr-btn pri" type="submit">Save settings</button>
          </form>
        </details>
      </div>
      @endif
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('form.vr-once').forEach(function (f) { f.addEventListener('submit', function () { var b = f.querySelector('button[type=submit]'); setTimeout(function () { b.disabled = true; }, 0); }); });
</script>
@endsection
