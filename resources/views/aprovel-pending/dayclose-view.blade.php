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
  .dayclose-block {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  }
  .dayclose-block-header {
    background-color: #f4f5fa;
    font-weight: 600;
    font-size: 1rem;
    border-bottom: 1px solid #e9ecef;
    color: #3e3f5e;
  }
  .dayclose-label {
    display: block;
    font-size: 0.8rem;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
  }
  .dayclose-value {
    padding: 0.5rem 0.75rem;
    background-color: #f7f7fb;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    min-height: 38px;
    font-size: 0.95rem;
  }
  .submitbutton {
    text-align: left !important;
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Day Close View</h1></div><div class="mz-right"></div></div>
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
                  <form class="form-sample" id="approveForm"  action="{{ url('dayclose-aprovel.update') }}" method="post" enctype="multipart/form-data"  >
                          {{csrf_field()}}
                             <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <div class="row">
                        
                        
                        <input type="hidden" value="{{$results->id}}" name="id">
                        
                        
                    <div class="col-12">

                      <!-- General Details Block -->
                      <div class="card dayclose-block mb-3">
                        <div class="card-header dayclose-block-header">General Details</div>
                        <div class="card-body">
                          <div class="row">
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Date</label>
                              <input type="date" class="form-control" name="in_date" required value="{{ $inDate ?? '' }}">
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Van</label>
                              <div class="dayclose-value">@foreach($results->van as $van) {{$van->name}}@endforeach</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">User</label>
                              <div class="dayclose-value">@foreach($results->user as $user) {{$user->name}}@endforeach</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Scheduled</label>
                              <div class="dayclose-value">{{$results->scheduled}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Visited</label>
                              <div class="dayclose-value">{{$results->visited}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Non Visited</label>
                              <div class="dayclose-value">0</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Pending Visit</label>
                              <div class="dayclose-value">0</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">No of Sale</label>
                              <div class="dayclose-value">{{$results->no_of_sales}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Amount of Sale</label>
                              <div class="dayclose-value">{{ number_format($results->amount_of_sales , $currencyDecimals ?? 2)}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">No of Order</label>
                              <div class="dayclose-value">{{$results->no_of_order}}</div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                              <label class="dayclose-label">Amount of Order</label>
                              <div class="dayclose-value">{{ number_format($results->amount_of_order , $currencyDecimals ?? 2)}}</div>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Cash Details Block -->
                      <div class="card dayclose-block mb-3">
                        <div class="card-header dayclose-block-header">Cash Details</div>
                        <div class="card-body">
                          <div class="row">
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Opening Cash in Hand</label>
                              <input type="text" class="form-control" name="last_day_balance_amount" id="last_day_balance_amount" value="{{number_format($results->last_day_balance_amount , $currencyDecimals ?? 2)}}" readonly>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cash Collected</label>
                              <input type="text" class="form-control" name="cash_collected" id="cash_collected" value="{{number_format($results->collection_cash_amount , $currencyDecimals ?? 2)}}" readonly>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Expense</label>
                              <input type="text" class="form-control" name="expense" id="expense" value="{{number_format($results->expense , $currencyDecimals ?? 2)}}" readonly>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cash Deposited</label>
                              <input type="text" class="form-control" name="cash_deposited" id="cash_deposited" value="{{number_format($results->cash_deposited , $currencyDecimals ?? 2)}}">
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cash Hand Over</label>
                              <input type="text" class="form-control" name="cash_hand_over" id="cash_hand_over" value="{{number_format($results->cash_hand_over , $currencyDecimals ?? 2)}}">
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Balance Cash in Hand</label>
                              <input type="text" class="form-control" name="balance_cash_in_hand" id="balance_cash_in_hand" value="{{number_format($results->balance_cash_in_hand , $currencyDecimals ?? 2)}}" readonly>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Cheque Details Block -->
                      <div class="card dayclose-block mb-3">
                        <div class="card-header dayclose-block-header">Cheque Details</div>
                        <div class="card-body">
                          <input type="hidden" name="last_day_balance_no_of_cheque" id="last_day_balance_no_of_cheque" value="{{$results->last_day_balance_no_of_cheque}}">
                          <input type="hidden" name="last_day_balance_cheque_amount" id="last_day_balance_cheque_amount" value="{{$results->last_day_balance_cheque_amount}}">
                          <div class="row">
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Collected (No.)</label>
                              <input type="text" class="form-control" name="collection_no_of_cheque" id="collection_no_of_cheque" value="{{$results->collection_no_of_cheque}}" readonly>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Collected (Amount)</label>
                              <input type="text" class="form-control" name="collection_cheque_amount" id="collection_cheque_amount" value="{{ number_format($results->collection_cheque_amount , $currencyDecimals ?? 2)}}" readonly>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3"></div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Deposited (No.)</label>
                              <input type="text" class="form-control" name="no_of_cheque_deposited" id="no_of_cheque_deposited" value="{{$results->no_of_cheque_deposited}}">
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Deposited (Amount)</label>
                              <input type="text" class="form-control" name="cheque_deposited_amount" id="cheque_deposited_amount" value="{{ number_format($results->cheque_deposited_amount , $currencyDecimals ?? 2)}}">
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3"></div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Hand Over (No.)</label>
<input type="text"
       class="form-control"
       name="no_of_cheque_hand_over"
       id="no_of_cheque_hand_over"
       value="{{$results->no_of_cheque_hand_over}}">                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Cheque Hand Over (Amount)</label>
                              <input type="text" class="form-control" name="cheque_hand_over_amount" id="cheque_hand_over_amount" value="{{ number_format($results->cheque_hand_over_amount , $currencyDecimals ?? 2)}}">
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3"></div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Balance Cheque in Hand (No.)</label>
                              <input type="text" class="form-control" name="no_of_cheque_in_hand" id="no_of_cheque_in_hand" value="{{$results->no_of_cheque_in_hand}}" readonly>
                            </div>
                            <div class="col-md-4 col-sm-6 mb-3">
                              <label class="dayclose-label">Balance Cheque in Hand (Amount)</label>
                              <input type="text" class="form-control" name="cheque_amount_in_hand" id="cheque_amount_in_hand" value="{{ number_format($results->cheque_amount_in_hand , $currencyDecimals ?? 2)}}" readonly>
                            </div>
                          </div>
                        </div>
                      </div>

                    </div>

@if($results->documents->count() > 0)
    <div class="row mt-4">
    <div class="col-12">
        <h4 class="card-title">Uploaded Documents</h4>

        <div class="row">
            @foreach($results->documents as $doc)
                <div class="col-md-6 grid-margin stretch-card">
                    <div class="card tale-bg">

                        @php
                            $filePath = public_path('uploads/dayclosedocuments/' . $doc->document_name);
                        @endphp

                        @if(file_exists($filePath))
                            <img src="{{ asset('uploads/dayclosedocuments/' . $doc->document_name) }}"
                                 alt="Day Close Document"
                                 style="width:100%; height:auto; display:block; margin:auto;">
                        @else
                            <img src="{{ asset('images/missing-file.png') }}"
                                 alt="Missing Document"
                                 style="width:100%; height:auto; display:block; margin:auto;">
                        @endif

                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

                <div class="submitbutton text-left d-flex justify-content-start">
                    <button type="submit" id="submitBtn" class="btn btn-primary mb-2 submit">Approve<i class="fas fa-save"></i>


</button>
<a href="{{ url('dayclose/'.$results->id.'/cancel') }}" 
   class="btn btn-danger mb-2 ml-2" 
   onclick="return confirm('Are you sure you want to cancel this action?');">
   Reject <i class="fas fa-ban"></i>
</a>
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
    // Pass PHP variable to JavaScript
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};
</script>
<!-- Your existing scripts -->
<script>
document.getElementById('approveForm').addEventListener('submit', function () {
    let submitButton = document.getElementById('submitBtn');
    submitButton.disabled = true;
    submitButton.innerHTML = 'Submitting...';
});
</script>
<script>
    function updateBalance() {
        // Remove commas before parsing
        const lastDayBalanceAmount = parseFloat(document.getElementById('last_day_balance_amount').value.replace(/,/g, '')) || 0;
        const cashCollected = parseFloat(document.getElementById('cash_collected').value.replace(/,/g, '')) || 0;
        const expense = parseFloat(document.getElementById('expense').value.replace(/,/g, '')) || 0;
        const cashDeposited = parseFloat(document.getElementById('cash_deposited').value.replace(/,/g, '')) || 0;
        const cashHandOver = parseFloat(document.getElementById('cash_hand_over').value.replace(/,/g, '')) || 0;
        
        const balanceCashInHand = (lastDayBalanceAmount + cashCollected) - (expense + cashDeposited + cashHandOver);
        document.getElementById('balance_cash_in_hand').value = balanceCashInHand.toFixed(currencyDecimals);
    }

    document.getElementById('cash_deposited').addEventListener('input', updateBalance);
    document.getElementById('cash_hand_over').addEventListener('input', updateBalance);
    updateBalance();
</script>
<script>
    function updateBalanceChequeInHand() {
        // Remove commas before parsing
        const lastDayBalanceChequeAmount = parseFloat(document.getElementById('last_day_balance_cheque_amount').value.replace(/,/g, '')) || 0;
        const collectionChequeAmount = parseFloat(document.getElementById('collection_cheque_amount').value.replace(/,/g, '')) || 0;
        const chequeDepositedAmount = parseFloat(document.getElementById('cheque_deposited_amount').value.replace(/,/g, '')) || 0;
        const chequeHandOverAmount = parseFloat(document.getElementById('cheque_hand_over_amount').value.replace(/,/g, '')) || 0;

        const balanceChequeInHand = (lastDayBalanceChequeAmount + collectionChequeAmount) - (chequeDepositedAmount + chequeHandOverAmount);
        
        document.getElementById('cheque_amount_in_hand').value = balanceChequeInHand.toFixed(currencyDecimals);
    }

    document.getElementById('cheque_deposited_amount').addEventListener('input', updateBalanceChequeInHand);
    document.getElementById('cheque_hand_over_amount').addEventListener('input', updateBalanceChequeInHand);
    updateBalanceChequeInHand();
</script>
<script>
function calculateNoOfChequeInHand() {
    let lastDayBalance = parseFloat(document.getElementById('last_day_balance_no_of_cheque').value) || 0;
    let collectionNoOfCheque = parseFloat(document.getElementById('collection_no_of_cheque').value) || 0;
    let noOfChequeDeposited = parseFloat(document.getElementById('no_of_cheque_deposited').value) || 0;
    let noOfChequeHandOver = parseFloat(document.getElementById('no_of_cheque_hand_over').value) || 0;

    let totalCheque = lastDayBalance + collectionNoOfCheque;

    let noOfChequeInHand = totalCheque - (noOfChequeDeposited + noOfChequeHandOver);

    document.getElementById('no_of_cheque_in_hand').value = noOfChequeInHand.toFixed(0);
}


function updateChequeHandOverNo() {

    let lastDayBalance = parseFloat(document.getElementById('last_day_balance_no_of_cheque').value) || 0;
    let collectionNoOfCheque = parseFloat(document.getElementById('collection_no_of_cheque').value) || 0;
    let noOfChequeDeposited = parseFloat(document.getElementById('no_of_cheque_deposited').value) || 0;

    let chequeHandOverAmount = parseFloat(
        document.getElementById('cheque_hand_over_amount').value
    ) || 0;

    let handOverNoInput = document.getElementById('no_of_cheque_hand_over');

    let totalCheque = lastDayBalance + collectionNoOfCheque;
    let availableCheque = totalCheque - noOfChequeDeposited;

    if (chequeHandOverAmount > 0) {
        // Automatically hand over all remaining cheques
        handOverNoInput.value = availableCheque;
    } else {
        // When amount is 0, set hand over count to 0 as well
        handOverNoInput.value = 0;
        handOverNoInput.readOnly = false; // Allow manual entry
    }

    calculateNoOfChequeInHand();
}


// Cheque Hand Over Amount changed
document.getElementById('cheque_hand_over_amount').addEventListener(
    'input',
    updateChequeHandOverNo
);


// Cheque Deposited No changed
document.getElementById('no_of_cheque_deposited').addEventListener(
    'input',
    updateChequeHandOverNo
);


// If user manually changes hand-over no when allowed
document.getElementById('no_of_cheque_hand_over').addEventListener(
    'input',
    calculateNoOfChequeInHand
);


// Initial calculation
updateChequeHandOverNo();
</script>
<script>
document.getElementById('approveForm').addEventListener('submit', function (e) {
    let submitButton = document.getElementById('submitBtn');
    submitButton.disabled = true;
    submitButton.innerHTML = 'Submitting...';
    
    // Remove commas from all numeric fields before submission
    const numericFields = [
        'cash_deposited',
        'cash_hand_over', 
        'cheque_deposited_amount',
        'cheque_hand_over_amount',
        'balance_cash_in_hand',
        'cheque_amount_in_hand'
    ];
    
    numericFields.forEach(function(id) {
        const field = document.getElementById(id);
        if (field) {
            // Remove commas and convert to float, then set back as string
            field.value = field.value.replace(/,/g, '');
        }
    });
    
    // For count fields (no commas expected, but just in case)
    const countFields = [
        'no_of_cheque_deposited',
        'no_of_cheque_hand_over',
        'no_of_cheque_in_hand'
    ];
    
    countFields.forEach(function(id) {
        const field = document.getElementById(id);
        if (field) {
            field.value = field.value.replace(/,/g, '');
        }
    });
});
</script>
@endsection