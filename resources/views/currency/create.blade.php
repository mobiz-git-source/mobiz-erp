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
      <div class="mz-hero"><div><h1>New currency</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('currency.index')])</div></div>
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

          <form class="form-sample" action="{{ route('currency.store') }}" method="POST">
            @csrf
              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

             @php
        use Illuminate\Support\Str;
    @endphp

    <input type="hidden" name="idempotency_token" value="{{ Str::uuid() }}">
            <div class="row">

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Code</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" placeholder="Currency Code" name="code" required value="{{ old('code') }}" />
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Country Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" placeholder="Country Name" name="country_name" required value="{{ old('country_name') }}" />
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Currency Name</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" placeholder="Currency Name" name="currency" required value="{{ old('currency') }}" />
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Is Default</label>
                  <div class="col-sm-9">
                    <select name="is_default" class="form-control" required>
                      <option value="0" >No</option>
                      <option value="1" >Yes</option>
                    </select> 
                  </div>
                </div>
              </div>
<!-- Add this after Currency Name field -->
<div class="col-md-12">
    <div class="form-group row">
        <label class="col-sm-2 col-form-label required">No of Decimals</label>
        <div class="col-sm-9">
            <input type="number" class="form-control" placeholder="Number of decimal " name="no_of_decimals" required value="" min="0" max="" />
            <!-- <small class="text-muted">Number of decimal places for this currency (0-8)</small> -->
        </div>
    </div>
</div>

 <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Minor Unit</label>
                  <div class="col-sm-9">
                    <input type="text" class="form-control" placeholder="" name="minor_unit" required value="{{ old('minor_unit') }}" />
                  </div>
                </div>
              </div>


              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label ">Denominations</label>
                  <div class="col-sm-9" id="denominations_wrapper">
                    <div class="denomination-row mb-2">
                      <input type="number" name="denominations[]" class="form-control d-inline-block w-75" placeholder="Enter denomination" step="any" >
                      <span class="remove-denom">✖</span>
                    </div>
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
      <div class="exchange-rate-row mb-2">
        <div class="d-inline-block w-25">
          <small>Purchase Rate</small>
          <input type="number" name="buying_rate[]" class="form-control" placeholder="Purchase Rate" step="any" required>
        </div>

        <div class="d-inline-block w-25 ml-2">
          <small>Sales Rate</small>
          <input type="number" name="selling_rate[]" class="form-control" placeholder="Sales Rate" step="any" required>
        </div>

        <div class="d-inline-block w-25 ml-2">
          <small>Effective Date</small>
          <input type="date" name="effective_date[]" class="form-control" required>
        </div>

        <span class="remove-rate" style="cursor:pointer; color:red; margin-left:10px;">✖</span>
      </div>
    </div>

    <div class="col-sm-9 offset-sm-2">
      <button type="button" id="add_exchange_rate" class="btn btn-primary btn-sm mt-2">Add Exchange Rate</button>
    </div>
  </div>
</div>


            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">
                Submit <i class="fas fa-save"></i>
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
document.querySelector('form').addEventListener('submit', function() {

    let btn = document.querySelector('.submit');

    btn.disabled = true;
    btn.innerHTML = 'Saving...';
});
</script>
<script>
  // Add new denomination row
  document.getElementById('add_denomination').addEventListener('click', function() {
      let wrapper = document.getElementById('denominations_wrapper');

      let row = document.createElement('div');
      row.className = 'denomination-row mb-2';

      let input = document.createElement('input');
     input.type = 'number';
input.name = 'denominations[]';
input.step = 'any'; // ✅ allow decimal values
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

  // Remove denomination for existing first row
  document.querySelectorAll('.remove-denom').forEach(function(el) {
      el.addEventListener('click', function() {
          el.parentElement.remove();
      });
  });
</script>
<script>
  // Add Exchange Rate row
  document.getElementById('add_exchange_rate').addEventListener('click', function() {
      let wrapper = document.getElementById('exchange_rates_wrapper');

      let row = document.createElement('div');
      row.className = 'exchange-rate-row mb-2';

      let buyInput = document.createElement('input');
      buyInput.type = 'number';
      buyInput.name = 'buying_rate[]';
      buyInput.className = 'form-control d-inline-block w-25';
      buyInput.placeholder = 'Purchase Rate';
      buyInput.step = 'any';
      buyInput.required = true;

      let sellInput = document.createElement('input');
      sellInput.type = 'number';
      sellInput.name = 'selling_rate[]';
      sellInput.className = 'form-control d-inline-block w-25 ml-2';
      sellInput.placeholder = 'Sales Rate';
      sellInput.step = 'any';
      sellInput.required = true;

      let dateInput = document.createElement('input');
      dateInput.type = 'date';
      dateInput.name = 'effective_date[]';
      dateInput.className = 'form-control d-inline-block w-25 ml-2';
      dateInput.required = true;

      let remove = document.createElement('span');
      remove.className = 'remove-rate';
      remove.innerHTML = '✖';
      remove.style.color = 'red';
      remove.style.marginLeft = '10px';
      remove.style.cursor = 'pointer';
      remove.addEventListener('click', function() {
          row.remove();
      });

      row.appendChild(buyInput);
      row.appendChild(sellInput);
      row.appendChild(dateInput);
      row.appendChild(remove);
      wrapper.appendChild(row);
  });

  // Remove Exchange Rate row
  document.querySelectorAll('.remove-rate').forEach(function(el) {
      el.addEventListener('click', function() {
          el.parentElement.remove();
      });
  });
</script>

@endsection
