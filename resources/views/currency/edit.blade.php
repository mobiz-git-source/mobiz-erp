@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
      content:" *";
      color: red;
  }
  .remove-denom {
      cursor: pointer;
      color: red;
      margin-left: 10px;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit currency</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('currency.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

          

          <div class="row"><br></div>

          <div class="col-xl-12 col-md-12 col-sm-12 col-12">
            @if ($errors->any())
              <div class="alert alert-danger">
                <ul>
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif
          </div>

          <form class="form-sample" action="{{ route('currency.update', $currency->id) }}" method="POST">
            @csrf
            @method('PUT')
                                  <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row">

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Code</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" name="code" required value="{{ old('code', $currency->code) }}" />
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Country Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" name="country_name" required value="{{ old('country_name', $currency->country_name) }}" />
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Currency Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" name="currency" required value="{{ old('currency', $currency->currency) }}" />
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Is Default</label>
                  <div class="col-sm-9">
                    <select name="is_default" class="form-control" required>
                      <option value="0" {{ $currency->is_default == 0 ? 'selected' : '' }}>No</option>
                      <option value="1" {{ $currency->is_default == 1 ? 'selected' : '' }}>Yes</option>
                    </select>
                  </div>
                </div>
              </div>
              <!-- Add decimals field in edit form -->
<div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">No of Decimals</label>
        <div class="col-sm-9">
            <input type="number" class="form-control" placeholder="Number of decimal places" name="no_of_decimals" required value="{{ old('no_of_decimals', $currency->no_of_decimals) }}" min="0" max="8" />
            <!-- <small class="text-muted">Number of decimal places for this currency (0-8)</small> -->
        </div>
    </div>
</div>
<div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Minor Unit</label>
                  <div class="col-sm-9">
<input type="text" class="form-control" name="minor_unit" required value="{{ $currency->minor_unit }}" />                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Denominations</label>
                  <div class="col-sm-9" id="denominations_wrapper">
                    @foreach($currency->denominations as $denom)
                      <div class="denomination-row mb-2">
                     <input type="number" name="denominations[]" step="any" class="form-control d-inline-block w-75" placeholder="Enter denomination" required value="{{ $denom->denomination }}">
                        <span class="remove-denom">✖</span>
                      </div>
                    @endforeach
                  </div>
                  <div class="col-sm-9 offset-sm-2">
                    <button type="button" id="add_denomination" class="btn btn-primary btn-sm mt-2">Add Denomination</button>
                  </div>
                </div>
              </div>

            </div>

          <div class="col-md-12">
  <div class="form-group row">
    <label class="col-sm-2 col-form-label">Exchange Rates</label>

    <div class="col-sm-9" id="exchange_rates_wrapper">

      {{-- Labels (displayed only once, not inside the loop) --}}
      <div class="mb-1">
        <small class="d-inline-block w-25">Purchase Rate</small>
        <small class="d-inline-block w-25 ml-2"> Sales Rate</small>
        <small class="d-inline-block w-25 ml-2">Effective Date</small>
      </div>

      {{-- Loop through existing exchange rates --}}
      @foreach ($currency->exchangeRates as $index => $rate)
        <div class="exchange-rate-row mb-2">
          <input type="number" name="buying_rate[]" class="form-control d-inline-block w-25"
                 placeholder="Purchase Rate" value="{{ $rate->buying_rate }}" step="any" required>

          <input type="number" name="selling_rate[]" class="form-control d-inline-block w-25 ml-2"
                 placeholder="Sales Rate" value="{{ $rate->selling_rate }}" step="any" required>

          <input type="date" name="effective_date[]" class="form-control d-inline-block w-25 ml-2"
                 value="{{ $rate->effective_date }}" required>

          <span class="remove-rate text-danger ms-2" style="cursor:pointer;">✖</span>
        </div>
      @endforeach
    </div>

    <div class="col-sm-9 offset-sm-2">
      <button type="button" id="add_exchange_rate" class="btn btn-primary btn-sm mt-2">Add Exchange Rate</button>
    </div>
  </div>
</div>

<style>
  small {
    font-size: 11px;
    color: #141111ff;
  }
</style>



            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">
                Update <i class="fas fa-save"></i>
              </button>
            </div>

          </form>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection

@section('script')
<script>
  // Add new denomination row
  document.getElementById('add_denomination').addEventListener('click', function() {
      let wrapper = document.getElementById('denominations_wrapper');

      let row = document.createElement('div');
      row.className = 'denomination-row mb-2';

      let input = document.createElement('input');
     input.type = 'number';
input.name = 'denominations[]';
input.step = 'any';
input.className = 'form-control d-inline-block w-75';
input.placeholder = 'Enter denomination';
input.required = true;


      let remove = document.createElement('span');
      remove.className = 'remove-denom';
      remove.innerHTML = '✖';
      remove.addEventListener('click', function() {
          row.remove();
      });

      row.appendChild(input);
      row.appendChild(remove);
      wrapper.appendChild(row);
  });

  // Remove existing denominations
  document.querySelectorAll('.remove-denom').forEach(function(el) {
      el.addEventListener('click', function() {
          el.parentElement.remove();
      });
  });
</script>

<script>
  document.getElementById('add_exchange_rate').addEventListener('click', function() {
      let wrapper = document.getElementById('exchange_rates_wrapper');

      let row = document.createElement('div');
      row.className = 'exchange-rate-row mb-2';

      row.innerHTML = `
          <input type="number" name="buying_rate[]" class="form-control d-inline-block w-25" placeholder="Purchase Rate" step="any" required>
          <input type="number" name="selling_rate[]" class="form-control d-inline-block w-25 ml-2" placeholder="Sales Rate" step="any" required>
          <input type="date" name="effective_date[]" class="form-control d-inline-block w-25 ml-2" required>
          <span class="remove-rate text-danger ms-2" style="cursor:pointer;">✖</span>
      `;

      row.querySelector('.remove-rate').addEventListener('click', () => row.remove());
      wrapper.appendChild(row);
  });

  document.querySelectorAll('.remove-rate').forEach(function(el) {
      el.addEventListener('click', function() {
          el.parentElement.remove();
      });
  });
</script>

@endsection
