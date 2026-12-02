@extends('layouts.layout')
@section('content')
<style>
  .required:after {
    content:" *";
    color: red;
  }
</style>
<div class="main-panel">
<div class="content-wrapper">
<div class="col-12 grid-margin createtable">
              <div class="card">
                <div class="card-body">
           
                  
                        <div class="row">
                        <div class="col-md-6">
                                 <h4 class="card-title">New Payment Collection</h4>
                        </div>
                           <div class="col-md-6 heading">
                             <a href="{{ url('group-cheque-collection') }}" class="backicon"><i class="mdi mdi-backburger"></i></a>
                        </div>
                        <div class="col-md-6">
                        </div>
                    </div>
                    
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
        <form class="form-sample" action="{{ route('payment-collection-new.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="row">
        {{-- Date --}}
        <div class="col-md-6">
            <div class="form-group row">
                <label class="col-sm-3 col-form-label required">Date</label>
                <div class="col-sm-9">
                    <input type="date" class="form-control" name="in_date" required value="{{ old('in_date') }}" />
                </div>
            </div>
        </div>

        {{-- Customer Type --}}
        <div class="col-md-6">
            <div class="form-group row">
                <label class="col-sm-2 col-form-label required"> Type</label>
                <div class="col-sm-9">
                    <select class="form-control" id="customer_type" name="customer_type">
                        <option value="Individual">Individual</option>
                        <option value="Group">Group</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group row">
                <label class="col-sm-2 col-form-label required"> Mode</label>
                <div class="col-sm-9">
                    <select class="form-control" id="payment_type" name="payment_type">
                        <option value="Cash">Cash</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Transfer">Transfer</option>
                    </select>
                </div>
            </div>
        </div>

<!-- CUSTOMER SECTION -->
<div class="col-md-6 customer-section">
  <div class="form-group row">
    <label class="col-sm-3 col-form-label required">Customer </label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg select2" id="customer_id" name="customer_id">
        @foreach($customer as $custome)
          <option value="{{$custome->id}}">{{$custome->name}}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>

<!-- GROUP SECTION -->
<div class="col-md-12 group-section" style="display: none;">
  <div class="form-group row">
    <label class="col-sm-2 col-form-label required">Group </label>
    <div class="col-sm-9">
      <select class="form-control form-control-lg select2" id="group_id" name="group_id">
      <option >Select Group</option>
        @foreach($customerGroup as $group)
          <option value="{{$group->id}}">{{$group->name}}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>
<div id="cheque_fields"  style="display: none;">
<div class="col-md-6" >
  <div class="form-group row">
  <label class="form-label">Bank</label>
    <div class="col-sm-9">
    <input type="text" class="form-control" name="bank">
    </div>
  </div>
</div>
<div class="col-md-6" >
  <div class="form-group row">
  <label class="form-label">Cheque Date</label>
    <div class="col-sm-9">
    <input type="date" class="form-control" name="cheque_date">
    </div>
  </div>
</div>
<div class="col-md-6" >
  <div class="form-group row">
  <label class="form-label">Cheque No</label>
    <div class="col-sm-9">
    <input type="text" class="form-control" name="cheque_no">
    </div>
  </div>
</div>

</div>
<div  id="transfer_fields" style="display: none;">
    <div class="col-md-4 mb-3">
        <label class="form-label">Transfer ID</label>
        <input type="text" class="form-control" name="transfer_id">
    </div>
</div>
<div class="row">
  <!-- Cheque Fields -->


<!-- Transfer Fields -->

  <!-- Collection Amount -->
  <div class="col-md-6">
    <div class="form-group row">
      <label class="col-sm-4 col-form-label">Collection Amount</label>
      <div class="col-sm-8">
        <input type="text" class="form-control" name="amount" id="amount" required />
      </div>
    </div>
  </div>

  <!-- Allocated Amount -->
  <div class="col-md-6">
    <div class="form-group row">
      <label class="col-sm-4 col-form-label">Allocated Amount</label>
      <div class="col-sm-8">
        <input type="text" class="form-control" name="allocated_amount" id="allocated_amount" required readonly />
      </div>
    </div>
  </div>

  <!-- Balance Amount -->
  <div class="col-md-6">
    <div class="form-group row">
      <label class="col-sm-4 col-form-label">Balance Amount</label>
      <div class="col-sm-8">
        <input type="text" class="form-control" name="balance_amount" id="balance_amount" />
      </div>
    </div>
  </div>

  <!-- Round Off -->
  <div class="col-md-6">
    <div class="form-group row">
      <label class="col-sm-4 col-form-label">Round Off</label>
      <div class="col-sm-8">
        <input type="text" class="form-control" name="round_off" id="round_off" />
      </div>
    </div>
  </div>
</div>



    {{-- Invoice List --}}
    <div id="invoice-list"></div>

    <div class="submitbutton mt-3">
        <button type="submit" class="btn btn-primary">Submit <i class="fas fa-save"></i></button>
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
$(document).ready(function() {
    $('.select2').select2();

    function toggleSections() {
        var type = $('#customer_type').val();
        if (type === 'Individual') {
            $('.customer-section').show();
            $('.group-section').hide();
            $('#invoice-list').html('');
        } else {
            $('.customer-section').hide();
            $('.group-section').show();
            $('#invoice-list').html('');
        }
    }

    $('#customer_type').on('change', function() {
        toggleSections();
    });


    $('#customer_id').on('change', function() {
        let id = $(this).val();
        if (id) {
            $.ajax({
                url: '{{ route("fetch.customer.invoices") }}',
                type: 'GET',
                data: { customer_id: id },
                success: function(data) {
                    $('#invoice-list').html(data);
                }
            });
        } else {
            $('#invoice-list').html('');
        }
    });

    $('#group_id').on('change', function() {
        let id = $(this).val();
        if (id) {
            $.ajax({
                url: '{{ route("fetch.group.invoices") }}',
                type: 'GET',
                data: { group_id: id },
                success: function(data) {
                    $('#invoice-list').html(data);
                }
            });
        } else {
            $('#invoice-list').html('');
        }
    });

    toggleSections(); // Initialize on load
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    $(document).on('keyup', '.collected-amount', function () {
        // Fields and elements
        const collectedAmounts = document.querySelectorAll('.collected-amount');
        const allocatedAmountField = document.getElementById('allocated_amount');
        
        const totalAmountField = document.getElementById('amount');
        const balanceAmountField = document.getElementById('balance_amount');

        let total = 0.00;
        let balance = 0.00;
       
        
        
        // Calculate the total of all collected amounts
        collectedAmounts.forEach(function (input) {
            const value = parseFloat(input.value) || 0; // Parse value, default to 0 if invalid
            
            // Find the parent row and get the invoice type
            const row = input.closest('tr'); // Assuming rows are the container
            const invoiceType = row.querySelector('.invoice-type').value;

            // Adjust the value for salesreturn
            const adjustedValue = invoiceType === 'salesreturn' ? -value  : invoiceType === 'payment_voucher' 
            ? -value// Replace with your logic for payment_voucher
            : value;
            total += adjustedValue; // Add the value (can be negative)
        });

        // Parse total amount field value
        const totalAmount = parseFloat(totalAmountField.value) || 0; // Default to 0 if invalid

        // Calculate balance
        balance = totalAmount - total;

        // Update the balance and allocated fields
        balanceAmountField.value = balance.toFixed(2); // Set balance amount
        allocatedAmountField.value = total.toFixed(2); // Set allocated amount
    });
});

document.querySelector('#myForm').addEventListener('submit', function (e) {

    // Select the input fields for allocatedAmount and totalAmount
    const allocatedAmountField = document.getElementById('allocated_amount');
    const totalAmountField = document.getElementById('amount');
    const balanceAmountField = document.getElementById('balance_amount');
    
    // Get their values and parse them as floats
    const allocatedAmount = parseFloat(allocatedAmountField.value) || 0;
    const totalAmount = parseFloat(totalAmountField.value) || 0;
    const balanceAmount = parseFloat(balanceAmountField.value) || 0;
    // Check if allocatedAmount matches totalAmount
    if (balanceAmount !== 0) {
        e.preventDefault(); // Prevent form submission
        alert('Please allocate the full amount before saving.');
    }
});

</script>
<script>
    $(document).ready(function () {


      $('#round_off').on('keyup change', function () {
    var amount = parseFloat($('#amount').val()) || 0;
    var allocated_amount = parseFloat($('#allocated_amount').val()) || 0;
    var roundOff = parseFloat($('#round_off').val()) || 0;
    var adjustedAmount = (amount-allocated_amount) - roundOff;

    $('#balance_amount').val(adjustedAmount.toFixed(2));
});
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const paymentType = document.getElementById("payment_type");
    const chequeFields = document.getElementById("cheque_fields");
    const transferFields = document.getElementById("transfer_fields");
    // const bankField = document.getElementById("bank_field");

    function toggleFields() {
        const selectedValue = paymentType.value;

        chequeFields.style.display = selectedValue === "Cheque" ? "block" : "none";
        transferFields.style.display = selectedValue === "Transfer" ? "block" : "none";
        // bankField.style.display = (selectedValue === "Cheque" || selectedValue === "Transfer") ? "block" : "none";
    }

    paymentType.addEventListener("change", toggleFields);

    // Initial call in case the form is loaded with a preselected value
    toggleFields();
});
</script>
@endsection