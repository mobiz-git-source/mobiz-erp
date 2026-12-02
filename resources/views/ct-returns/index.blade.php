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
            <h1>Corporate tax returns</h1>
            <p>UAE corporate tax per financial year: 0% up to AED 375,000 of taxable income, 9% above it. Return and payment are due 9 months after the year end.</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="vr-hb" href="{{ route('vat-returns.index') }}">VAT returns</a></div>
        </div>
        @if(empty($notReady))
        <div class="chips">
          @if($settings->trn)<span class="chip">CT TRN {{ $settings->trn }}</span>@endif
          <span class="chip">Financial year starts {{ \Carbon\Carbon::create(2000, $settings->fy_start_month, $settings->fy_start_day)->format('j M') }}</span>
          <span class="chip">Tax losses to carry forward {{ $m($lossesNow) }}</span>
        </div>
        @endif
      </div>

      @if(session('error'))<div class="vr-alert err">{{ session('error') }}</div>@endif
      @if(session('success'))<div class="vr-alert ok">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="vr-alert err">{{ $errors->first() }}</div>@endif

      @if(!empty($notReady))
        <div class="vr-card"><b>The corporate tax tables are not set up yet.</b><div class="vr-muted" style="margin-top:4px">Run <code>ct_module_setup.sql</code> once on the database, then reload this page.</div></div>
      @else
      <div class="vr-grid">
        <div class="vr-card c4">
          <h3><span>New return</span><small>last complete financial year suggested</small></h3>
          <form method="POST" action="{{ route('ct-returns.store') }}" class="vr-once">
            @csrf
            <div class="vr-fg">
              <div class="vr-f"><label>From</label><input type="date" class="fc" name="period_from" value="{{ old('period_from', $suggest['from']) }}" required></div>
              <div class="vr-f"><label>To</label><input type="date" class="fc" name="period_to" value="{{ old('period_to', $suggest['to']) }}" required></div>
            </div>
            <p class="vr-muted" style="margin:8px 0 10px">Profit comes from the books (revenue and expense accounts, as in the P&amp;L). The UAE adjustments, Small Business Relief and tax losses are applied automatically; you can check and adjust before filing.</p>
            <button class="vr-btn pri" type="submit">Create draft return</button>
          </form>
        </div>

        <div class="vr-card c8">
          <h3><span>Returns</span><small>click a row to open</small></h3>
          <div style="overflow-x:auto">
          <table class="vr-tbl">
            <thead><tr><th>Return</th><th>Tax period</th><th>Due</th><th class="n">Revenue</th><th class="n">Taxable income</th><th class="n">Tax due</th><th class="n">Paid</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($returns as $r)
                @php $late = in_array($r->status, ['Filed', 'Part paid']) && (float) $r->tax_due > (float) $r->settled && $r->due_date < date('Y-m-d'); @endphp
                <tr class="click" onclick="location.href='{{ route('ct-returns.show', $r->id) }}'">
                  <td><b>{{ $r->return_no }}</b>@if($r->sbr_elected)<div class="vr-muted">Small Business Relief</div>@endif</td>
                  <td>{{ $d($r->period_from) }} – {{ $d($r->period_to) }}</td>
                  <td style="{{ $late ? 'color:var(--bad);font-weight:700' : '' }}">{{ $d($r->due_date) }}</td>
                  <td class="n">{{ $m($r->revenue) }}</td>
                  <td class="n">{{ $m($r->taxable_income) }}</td>
                  <td class="n"><b>{{ $m($r->tax_due) }}</b></td>
                  <td class="n">{{ $m($r->settled) }}</td>
                  <td><span class="pill p-{{ \Illuminate\Support\Str::before($r->status, ' ') }}">{{ $r->status }}</span></td>
                </tr>
              @empty
                <tr><td colspan="8" class="vr-muted" style="text-align:center;padding:24px">No corporate tax returns yet.</td></tr>
              @endforelse
            </tbody>
          </table>
          </div>
        </div>

        <details class="vr-card c12" {{ $settings->id ? '' : 'open' }}>
          <summary>Corporate tax settings {!! $settings->id ? '' : '<span class="pill p-Part" style="margin-left:6px">not saved yet</span>' !!}</summary>
          <form method="POST" action="{{ route('ct-returns.settings') }}" style="margin-top:12px">
            @csrf
            @php
              $one = function ($name, $value, $required = true) use ($accounts) {
                  $h = '<select class="fc" name="' . $name . '"' . ($required ? ' required' : '') . '><option value="">' . ($required ? 'Choose account' : 'None') . '</option>';
                  foreach ($accounts as $a) { $h .= '<option value="' . $a->id . '"' . ((string) old($name, $value) === (string) $a->id ? ' selected' : '') . '>' . e($a->name) . ' (' . e($a->account_type) . ')</option>'; }
                  return $h . '</select>';
              };
              $many = function ($name, $json, $type) use ($accounts) {
                  $sel = array_map('intval', json_decode((string) $json, true) ?: []);
                  $h = '<select class="fc" name="' . $name . '[]" multiple style="height:120px;padding:6px">';
                  foreach ($accounts->where('account_type', $type) as $a) { $h .= '<option value="' . $a->id . '"' . (in_array((int) $a->id, $sel, true) ? ' selected' : '') . '>' . e($a->name) . '</option>'; }
                  return $h . '</select>';
              };
              $months = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            @endphp
            <div class="vr-fg">
              <div class="vr-f"><label>Corporate tax TRN</label><input class="fc" name="trn" value="{{ old('trn', $settings->trn) }}" maxlength="30"></div>
              <div class="vr-f"><label>Financial year starts (month)</label><select class="fc" name="fy_start_month">@foreach($months as $k => $mn)<option value="{{ $k }}" {{ (int) old('fy_start_month', $settings->fy_start_month) === $k ? 'selected' : '' }}>{{ $mn }}</option>@endforeach</select></div>
              <div class="vr-f"><label>Day</label><input type="number" min="1" max="28" class="fc" name="fy_start_day" value="{{ old('fy_start_day', $settings->fy_start_day) }}"></div>
              <div class="vr-f"><label>Tax losses before this module</label><input type="number" step="any" min="0" class="fc" name="opening_tax_losses" value="{{ old('opening_tax_losses', (float) $settings->opening_tax_losses) }}"></div>
            </div>
            <div class="vr-fg" style="margin-top:10px">
              <div class="vr-f"><label>Corporate tax expense</label>{!! $one('expense_account_id', $settings->expense_account_id) !!}</div>
              <div class="vr-f"><label>Corporate tax payable</label>{!! $one('payable_account_id', $settings->payable_account_id) !!}</div>
              <div class="vr-f"><label>Penalty expense</label>{!! $one('penalty_account_id', $settings->penalty_account_id, false) !!}</div>
            </div>
            <p class="vr-muted" style="margin:12px 0 6px">Tag the accounts the UAE rules treat differently (Ctrl / Cmd-click to choose several):</p>
            <div class="vr-fg">
              <div class="vr-f"><label>Client entertainment (50% not deductible)</label>{!! $many('entertainment_accounts', $settings->entertainment_accounts, 'Expense') !!}</div>
              <div class="vr-f"><label>Fines &amp; penalties (not deductible)</label>{!! $many('fines_accounts', $settings->fines_accounts, 'Expense') !!}</div>
              <div class="vr-f"><label>Donations to non-qualifying bodies</label>{!! $many('donations_accounts', $settings->donations_accounts, 'Expense') !!}</div>
              <div class="vr-f"><label>Other not deductible</label>{!! $many('nondeductible_accounts', $settings->nondeductible_accounts, 'Expense') !!}</div>
              <div class="vr-f"><label>Exempt income (e.g. qualifying dividends)</label>{!! $many('exempt_income_accounts', $settings->exempt_income_accounts, 'Revenue') !!}</div>
            </div>
            <div style="margin-top:12px"><button class="vr-btn pri" type="submit">Save settings</button></div>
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
