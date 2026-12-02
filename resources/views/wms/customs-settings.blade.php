@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $R = \App\Http\Controllers\WmsController::WMS_REGIMES; $v = fn ($k) => old($k, $s->$k ?? ''); @endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero"><div><h1>Customs setup</h1><p>How this warehouse is regulated — drives BoE validity, alerts and the e-Mirsal export</p></div></div>
      @include('wms.partials-nav')
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
      @unless($ready)<div class="mz-alert err">The customs tables are missing — run <b>wms_customs_setup.sql</b> first.</div>@endunless

      <form class="mz-card wf" style="padding:18px" method="POST" action="{{ route('wms.customs.settings.save') }}">
        @csrf
        <div class="sec" style="margin-top:0">Regime</div>
        <div class="grid">
          @foreach($R as $k => $label)
            <label style="display:flex;gap:10px;align-items:flex-start;text-transform:none;letter-spacing:0;font-size:.86rem;color:var(--ink);border:1px solid var(--line);border-radius:10px;padding:12px;cursor:pointer">
              <input type="radio" name="regime" value="{{ $k }}" {{ $v('regime') === $k ? 'checked' : '' }} style="margin-top:3px">
              <span><b>{{ $label }}</b><br><small style="color:var(--muted);font-weight:500">
                @if($k === 'mainland') Goods are duty-paid on arrival; BoE kept for reference.
                @elseif($k === 'free_zone') Goods stay duty-suspended inside the zone; transfers and exits need a BoE.
                @else Duty suspended in a customs-bonded warehouse; each import BoE has a validity period. @endif
              </small></span>
            </label>
          @endforeach
        </div>

        <div class="sec">Codes</div>
        <div class="grid">
          <div><label for="zone_name">Zone / authority</label><input class="fc" id="zone_name" name="zone_name" value="{{ $v('zone_name') }}" placeholder="e.g. JAFZA, Dubai Customs"></div>
          <div><label for="facility_code">Warehouse / facility code</label><input class="fc" id="facility_code" name="facility_code" value="{{ $v('facility_code') }}"></div>
          <div><label for="importer_code">Importer / business code</label><input class="fc" id="importer_code" name="importer_code" value="{{ $v('importer_code') }}"></div>
          <div><label for="agent_code">Clearing agent code</label><input class="fc" id="agent_code" name="agent_code" value="{{ $v('agent_code') }}"></div>
        </div>

        <div class="sec">Bill of Entry rules</div>
        <div class="grid">
          <div><label for="boe_validity_days">BoE validity (days)</label><input class="fc" type="number" min="0" id="boe_validity_days" name="boe_validity_days" value="{{ $v('boe_validity_days') }}">
            <div class="hint">Sets "valid until" on new IN BoEs. 0 = no limit.</div></div>
          <div><label for="alert_days">Warn before expiry (days)</label><input class="fc" type="number" min="0" id="alert_days" name="alert_days" value="{{ $v('alert_days') }}"></div>
          <div class="span2" style="display:flex;flex-direction:column;gap:8px;padding-top:20px">
            <label style="display:flex;gap:8px;align-items:center;text-transform:none;letter-spacing:0;font-size:.84rem;color:var(--ink)"><input type="checkbox" name="require_boe_on_receipt" value="1" {{ $v('require_boe_on_receipt') ? 'checked' : '' }}> A BoE number is expected on every receipt</label>
            <label style="display:flex;gap:8px;align-items:center;text-transform:none;letter-spacing:0;font-size:.84rem;color:var(--ink)"><input type="checkbox" name="require_boe_on_dispatch" value="1" {{ $v('require_boe_on_dispatch') ? 'checked' : '' }}> An exit / transfer BoE is expected on dispatch</label>
          </div>
        </div>
        <div class="foot"><button class="mz-btn primary" type="submit" {{ $ready ? '' : 'disabled' }}><i class="mdi mdi-content-save"></i> Save</button></div>
      </form>
    </div>
  </div>
</div>
@endsection
