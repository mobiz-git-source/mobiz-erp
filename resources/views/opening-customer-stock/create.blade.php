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
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New opening customer stock</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('opening-customer-stock.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
           
                  
                        
                    
                    <div class="row">
                    <br>
                   </div>
                
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
          @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
          
        </div>
        <form action="{{ route('uploadOpeningStock') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div>
        <label for="file">Upload Opening Stock File:</label>
        <input type="file" name="file" required>
    </div>
    <button type="submit">Upload</button>
</form>
                  <form class="form-sample"  action="{{ route('opening-customer-stock.store') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                              <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                    <div class="row">
                        
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Date</label>
                          <div class="col-sm-9">
                            <input type="date" class="form-control"  name="date"  required="true" value="{{old('date')}}" />
                          </div>
                        </div>
                      </div>

                    <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Customer </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" id="customer_id" name="customer_id">
                          @foreach($customer as $customer)
                      <option value="{{$customer->id}}">{{$customer->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Products </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" id="product_id" name="product_id">
                          @foreach($products as $product)
                      <option value="{{$product->id}}">{{$product->name}}</option>
                   @endforeach
                       </select>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Unit </label>
                          <div class="col-sm-9">
                          <select class="form-control form-control-lg" id="unit_id" name="unit_id">
                        
                       </select>
                          </div>
                        </div>
                      </div>
                           
                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Qty</label>
                          <div class="col-sm-9">
                            <input type="text" class="form-control" placeholder="Qty" id="stock" name="stock" required="true"   value="{{old('stock')}}"  />
                          </div>
                        </div>
                      </div>      

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Amount</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="Amount" id="deposit_amount" name="deposit_amount" required="true" step="any"  value="{{old('deposit_amount')}}"  />
                          </div>
                        </div>
                      </div>      
                             <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required"> Product Serial</label>
                          <div class="col-sm-9">
                            <input type="number" class="form-control" placeholder="Product Serial" id="product_serial" name="product_serial" required="true" step="any"  value="{{old('product_serial')}}"  />
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12">
                        <div class="form-group row">
                          <label class="col-sm-2 col-form-label required">Status </label>
                          <div class="col-sm-9">
                        <select class="form-control form-control-lg" id="status" name="status" required>
                      <option value="Active">Active</option>
                     <option value="Approved">Approved</option>
                       </select>
                          </div>
                        </div>
                      </div>

                      </div>

                
                <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>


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
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#product_id').on('change', function() {
            var product_id = $(this).val();
            if (product_id) {
                $.ajax({
                    url: "{{ url('/get-selected-product-units') }}?product_id=" + product_id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        $('#unit_id').empty(); // Clear previous options
                        $('#unit_id').append('<option value="">Select Unit</option>');
                        console.log(data.units); // Check the structure in the console
                        $.each(data.units, function(key, unit) { // Use data.units here
                            $('#unit_id').append('<option value="' + unit.id + '">' + unit.name + '</option>');
                        });
                    },
                    error: function(xhr) {
                        console.error('Error fetching units:', xhr);
                    }
                });
            } else {
                $('#unit_id').empty();
                $('#unit_id').append('<option value="">Select Unit</option>');
            }
        });
    });
    document.addEventListener("DOMContentLoaded", function() {
        const stockInput = document.getElementById('stock');
        const productSerialInput = document.getElementById('product_serial');

        // Function to enable/disable the product serial field
        function toggleProductSerial() {
            if (stockInput.value === '1') {
                productSerialInput.removeAttribute('readonly');
            } else {
                productSerialInput.setAttribute('readonly', 'true');
                productSerialInput.value = ''; // Optionally clear the field if not enabled
            }
        }

        // Initial check on page load
        toggleProductSerial();

        // Check whenever stock value changes
        stockInput.addEventListener('input', toggleProductSerial);
    });
</script>

@endsection