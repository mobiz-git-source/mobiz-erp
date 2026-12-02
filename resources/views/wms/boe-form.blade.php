@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $v = fn ($k, $d = '') => old($k, $boe->$k ?? $d);
  $defType = $settings->regime === 'free_zone' ? 'import_fz' : 'import';
  $defDuty = $settings->regime === 'mainland' ? 'paid' : 'suspended';
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ !empty($boe->id) ? 'Edit BoE ' . $boe->boe_no : 'New Bill of Entry' }}</h1><p>Goods received with this number on the ASN / receipt are tracked against it</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => !empty($boe->id) ? route('wms.boe.show', $boe->id) : route('wms.boe.index')])</div>
      </div>
      @include('wms.partials-nav')
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <form class="mz-card wf" style="padding:18px" method="POST" action="{{ !empty($boe->id) ? route('wms.boe.update', $boe->id) : route('wms.boe.store') }}" autocomplete="off">
        @csrf
        <div class="grid">
          <div><label class="req" for="boe_no">BoE number</label><input class="fc" id="boe_no" name="boe_no" value="{{ $v('boe_no') }}" required maxlength="60"></div>
          <div><label class="req" for="boe_date">BoE date</label><input class="fc" type="date" id="boe_date" name="boe_date" value="{{ $v('boe_date', now()->toDateString()) }}" required></div>
          <div><label class="req" for="boe_type">Declaration type</label>
            <select class="fc" id="boe_type" name="boe_type" required>
              @foreach($types as $k => [$label, $dir])<option value="{{ $k }}" data-dir="{{ $dir }}" {{ $v('boe_type', $defType) === $k ? 'selected' : '' }}>{{ $label }} ({{ $dir }})</option>@endforeach
            </select></div>
          <div><label for="customer_id">Customer</label>
            <select class="fc" id="customer_id" name="customer_id"><option value="">—</option>
              @foreach($customers as $c)<option value="{{ $c->id }}" {{ (string) $v('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select></div>
          <div id="fAsn"><label for="asn_header_id">ASN</label>
            <select class="fc" id="asn_header_id" name="asn_header_id"><option value="">—</option>
              @foreach($asns as $a)<option value="{{ $a->id }}" {{ (string) $v('asn_header_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->doc_number }}</option>@endforeach
            </select></div>
          <div id="fRel"><label for="related_boe_id">Clears import BoE</label>
            <select class="fc" id="related_boe_id" name="related_boe_id"><option value="">—</option>
              @foreach($inBoes as $b)@if(empty($boe->id) || $b->id != $boe->id)<option value="{{ $b->id }}" {{ (string) $v('related_boe_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->boe_no }}</option>@endif @endforeach
            </select><div class="hint">Closes that BoE once its balance reaches zero.</div></div>
          <div><label for="port_code">Port / entry point</label><input class="fc" id="port_code" name="port_code" value="{{ $v('port_code') }}"></div>
          <div><label for="valid_until">Valid until</label><input class="fc" type="date" id="valid_until" name="valid_until" value="{{ $v('valid_until') }}">
            <div class="hint">{{ (int) $settings->boe_validity_days ? 'Blank = BoE date + ' . (int) $settings->boe_validity_days . ' days' : 'Blank = no limit' }}</div></div>
        </div>

        <div class="sec">Value & duty</div>
        <div class="grid">
          <div><label for="customs_value">Customs value</label><input class="fc" type="number" step="any" min="0" id="customs_value" name="customs_value" value="{{ $v('customs_value') }}"></div>
          <div><label for="currency">Currency</label><input class="fc" id="currency" name="currency" value="{{ $v('currency', 'AED') }}" maxlength="10"></div>
          <div><label for="duty_amount">Duty</label><input class="fc" type="number" step="any" min="0" id="duty_amount" name="duty_amount" value="{{ $v('duty_amount') }}"></div>
          <div><label for="vat_amount">Import VAT</label><input class="fc" type="number" step="any" min="0" id="vat_amount" name="vat_amount" value="{{ $v('vat_amount') }}"></div>
          <div><label class="req" for="duty_status">Duty status</label>
            <select class="fc" id="duty_status" name="duty_status">@foreach(['paid', 'suspended', 'exempt', 'guaranteed'] as $k)<option value="{{ $k }}" {{ $v('duty_status', $defDuty) === $k ? 'selected' : '' }}>{{ ucfirst($k) }}</option>@endforeach</select></div>
          <div><label for="declared_packages">Declared packages</label><input class="fc" type="number" min="0" id="declared_packages" name="declared_packages" value="{{ $v('declared_packages') }}"></div>
          <div><label for="declared_gross_kg">Declared gross kg</label><input class="fc" type="number" step="any" min="0" id="declared_gross_kg" name="declared_gross_kg" value="{{ $v('declared_gross_kg') }}"></div>
        </div>

        <div class="sec">e-Mirsal & status</div>
        <div class="grid">
          <div><label for="mirsal_ref">Mirsal reference</label><input class="fc" id="mirsal_ref" name="mirsal_ref" value="{{ $v('mirsal_ref') }}"></div>
          <div><label for="mirsal_status">Mirsal status</label>
            <select class="fc" id="mirsal_status" name="mirsal_status">@foreach(['draft', 'exported', 'submitted', 'approved', 'rejected'] as $k)<option value="{{ $k }}" {{ $v('mirsal_status', 'draft') === $k ? 'selected' : '' }}>{{ ucfirst($k) }}</option>@endforeach</select></div>
          <div><label for="status">BoE status</label>
            <select class="fc" id="status" name="status">@foreach(['open', 'closed', 'cancelled'] as $k)<option value="{{ $k }}" {{ $v('status', 'open') === $k ? 'selected' : '' }}>{{ ucfirst($k) }}</option>@endforeach</select></div>
          <div class="span-all"><label for="remarks">Remarks</label><textarea class="fc" id="remarks" name="remarks" maxlength="500">{{ $v('remarks') }}</textarea></div>
        </div>
        <div class="foot"><button class="mz-btn primary" type="submit"><i class="mdi mdi-content-save"></i> Save</button></div>
      </form>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var t = document.getElementById('boe_type');
  function sync() { var out = t.options[t.selectedIndex].dataset.dir === 'OUT';
    document.getElementById('fRel').style.display = out ? '' : 'none'; document.getElementById('fAsn').style.display = out ? 'none' : ''; }
  t.addEventListener('change', sync); sync();
})();
</script>
@endsection
