@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .lpg { padding:18px; display:grid; grid-template-columns:minmax(0, 420px) auto; gap:12px; align-items:end; }
  .lpg label { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .lpg label::after { content:' *'; color:#dc2626; }
  .lpg select { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .lpg select:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Link price group</h1><p>{{ $customer->name }} · the price group sets the selling prices for this customer</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('customer.index')])</div>
      </div>
      @if ($errors->any())<div class="mz-alert err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
      <div class="mz-card">
        <form action="{{ route('customers.linkPriceGroup') }}" method="POST" class="lpg">
          @csrf
          <input type="hidden" name="customer_id" value="{{ $customer->id }}">
          <div>
            <label for="lpgGroup">Price group</label>
            <select name="price_group_id" id="lpgGroup" required>
              @foreach($priceGroups as $priceGroup)
                <option value="{{ $priceGroup->id }}" {{ (string) $customer->price_group_id === (string) $priceGroup->id ? 'selected' : '' }}>{{ $priceGroup->name }}</option>
              @endforeach
            </select>
          </div>
          <div><button type="submit" class="mz-btn"><i class="mdi mdi-link-variant"></i> Link price group</button></div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
