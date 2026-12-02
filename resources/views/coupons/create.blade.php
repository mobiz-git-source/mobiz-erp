@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  .required:after {
    content: " *";
    color: red;
  }
  .custom-td {
    padding: 5px;
    line-height: 0.5;
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New coupon</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('coupons.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
        {{-- flash message (restored 2026-11-16) --}}
    @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif

          
          <br>
           @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
          <form class="form-sample" action="{{ route('coupons.store') }}" method="post" enctype="multipart/form-data">
            {{ csrf_field() }}
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

            <div class="row">
              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Select Product</label>
                  <div class="col-sm-9">
                    <select name="product_id" id="product_id" class="form-control" required>
                      <option value="">-- Select Product --</option>
                      @foreach($products as $product)
                      <option value="{{ $product->id }}">{{ $product->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label required">Product Serial</label>
                  <div class="col-sm-9">
                    <input type="text" name="product_serial" id="product_serial" class="form-control" required>
                  </div>
                </div>
              </div>

              <div class="col-md-12">
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">No. of Free Coupons</label>
                  <div class="col-sm-9">
                    <input type="number" name="no_of_free_coupons" id="no_of_free_coupons" class="form-control" required>
                  </div>
                </div>
                <div class="form-group row">
                  <label class="col-sm-2 col-form-label">Start Serial Code</label>
                  <div class="col-sm-9">
                    <input type="number" name="start_serial" id="start_serial" class="form-control" required>
                  </div>
                </div>

                <div class="col-md-12">
                  <div class="form-group row">
                    <label class="col-sm-2 col-form-label">No. of Coupons</label>
                    <div class="col-sm-9">
                      <input type="number" name="no_of_coupons" id="no_of_coupons" class="form-control" required>
                    </div>
                  </div>

                  <h4>Coupon Details</h4>
                  <table class="table table-bordered" id="couponTable">
                    <thead>
                      <tr>
                        <th>S No</th>
                        <th>Serial</th>
                        <th>Barcode</th>
                      </tr>
                    </thead>
                    <tbody id="couponTableBody">
                      <!-- Rows will be dynamically generated here -->
                    </tbody>
                  </table>
                  <br>
                  <h4>Free Coupon Details</h4>
                  <table class="table table-bordered" id="freeCouponTable">
                    <thead>
                      <tr>
                        <th>S No</th>
                        <th>Serial</th>
                        <th>Barcode</th>
                      </tr>
                    </thead>
                    <tbody id="freeCouponTableBody">
                      <!-- Rows will be dynamically generated here -->
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="submitbutton">
              <button type="submit" class="btn btn-primary mb-2 submit">Submit <i class="fas fa-save"></i></button>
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
  // Generate rows for regular coupons based on the number of coupons and start serial
  document.getElementById('no_of_coupons').addEventListener('input', function () {
    const noOfCoupons = parseInt(this.value);
    const startSerial = document.getElementById('start_serial').value;
    const couponTableBody = document.getElementById('couponTableBody');

    // Check if start_serial is empty
    if (!startSerial) {
      alert('Please enter the start serial number first.');
      return;
    }

    // Clear existing rows
    couponTableBody.innerHTML = '';

    // Generate rows based on the number of coupons entered
    for (let i = 0; i < noOfCoupons; i++) {
      const serialNo = String(parseInt(startSerial) + i).padStart(6, '0'); // Generate serial number
      const barcode = serialNo; // Example barcode generation based on serialNo

      const row = `
        <tr>
          <td class="custom-td">${i + 1}</td>
          <td class="custom-td">
          <input type="hidden" name="coupen_type[]" value="Normal" class="form-control" readonly>
            <input type="hidden" name="serial_no[]" value="${serialNo}" class="form-control" readonly>${serialNo}
          </td>
          <td class="custom-td">
            <input type="hidden" name="barcode[]" value="${barcode}" class="form-control" readonly>${barcode}
          </td>
        </tr>
      `;
      couponTableBody.innerHTML += row;
    }
  });

  // Generate rows for free coupons based on the number of free coupons and product serial
  document.getElementById('no_of_free_coupons').addEventListener('input', function () {
    const noOfFreeCoupons = parseInt(this.value);
    const productSerial = document.getElementById('product_serial').value;
    const couponTableBody = document.getElementById('freeCouponTableBody');

    // Clear existing rows
    couponTableBody.innerHTML = '';

    // Generate rows based on the number of free coupons entered
    for (let i = 0; i < noOfFreeCoupons; i++) {
      const serialNo = productSerial; // Use product serial as base for free coupons
      const barcode = productSerial; // Example barcode generation based on product serial

      const row = `
        <tr>
          <td class="custom-td">${i + 1}</td>
          <td class="custom-td">
          <input type="hidden" name="coupen_type[]" value="Free" class="form-control" readonly>
            <input type="hidden" name="serial_no[]" value="${serialNo}" class="form-control" readonly>${serialNo}
          </td>
          <td class="custom-td">
            <input type="hidden" name="barcode[]" value="${barcode}" class="form-control" readonly>${barcode}
          </td>
        </tr>
      `;
      couponTableBody.innerHTML += row;
    }
  });
</script>
@endsection
